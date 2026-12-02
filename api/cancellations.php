<?php
/**
 * API PEMBATALAN — Penanggung jawab: BACKEND 2
 *
 * POST api/cancellations.php                 {booking_id, alasan}        (user pemilik booking)
 * GET  api/cancellations.php?status=PENDING  -> daftar pengajuan          (staff/admin; status=SEMUA untuk riwayat)
 * PUT  api/cancellations.php?id=3            {aksi: "terima"|"tolak", catatan}   (staff/admin)
 *
 * Jika DITERIMA: pengajuan APPROVED + refund dihitung, booking CANCELLED (stok otomatis kembali),
 *                pembayaran REFUNDED (jika ada refund), dan tindakan dicatat di audit log.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/booking.php';
require_once __DIR__ . '/../includes/refund.php';

$method = api_mulai(['GET', 'POST', 'PUT']);
perbarui_status_otomatis($conn);

// ============================== POST: user mengajukan ==============================
if ($method === 'POST') {
  $user = api_butuh_login();
  $booking_id = input_int('booking_id');
  $alasan = input_teks('alasan');

  if (mb_strlen($alasan) < 10 || mb_strlen($alasan) > 500) {
    json_error('Alasan pembatalan 10–500 karakter.', 422, ['alasan' => 'Alasan 10–500 karakter.']);
  }

  $booking = db_satu($conn, 'SELECT * FROM bookings WHERE id = ? AND user_id = ?', 'ii', [$booking_id, $user['id']]);
  if (!$booking)
    json_error('Booking tidak ditemukan.', 404);
  if ($booking['status'] !== 'CONFIRMED')
    json_error('Hanya booking yang sudah dibayar dan belum check-in yang bisa dibatalkan.', 409);
  if ($booking['check_in'] <= date('Y-m-d'))
    json_error('Pembatalan hanya bisa diajukan sebelum tanggal check-in.', 409);
  if (db_satu($conn, 'SELECT id FROM cancellations WHERE booking_id = ?', 'i', [$booking_id])) {
    json_error('Pembatalan untuk booking ini sudah pernah diajukan.', 409);
  }

  db_jalankan(
    $conn,
    'INSERT INTO cancellations (booking_id, user_id, alasan) VALUES (?, ?, ?)',
    'iis',
    [$booking_id, $user['id'], $alasan]
  );

  json_ok([
    'id' => mysqli_insert_id($conn),
    'status' => 'PENDING',
    'perkiraan_refund' => hitung_refund((bool) $booking['dengan_asuransi'], (int) $booking['subtotal'], $booking['check_in']),
  ], 201);
}

$staff = api_butuh_role(['ADMIN', 'STAFF']);

// ============================== GET: daftar untuk staff ==============================
if ($method === 'GET') {
  $status = $_GET['status'] ?? 'PENDING';
  $where = in_array($status, ['PENDING', 'APPROVED', 'REJECTED'], true) ? ' WHERE c.status = ?' : '';

  $daftar = db_semua(
    $conn,
    'SELECT c.*, b.kode, b.check_in, b.check_out, b.jumlah_unit, b.nama_tamu, b.email_tamu, b.dengan_asuransi,
                b.subtotal, b.total, b.status AS status_booking, r.nama AS kamar, s.nama AS nama_staff
         FROM cancellations c
         JOIN bookings b ON b.id = c.booking_id
         JOIN room_types r ON r.id = b.room_type_id
         LEFT JOIN users s ON s.id = c.diproses_oleh' . $where .
    ' ORDER BY ' . ($status === 'PENDING' ? 'c.created_at ASC' : 'c.created_at DESC'),
    $where ? 's' : '',
    $where ? [$status] : []
  );

  json_ok(array_map(function ($c) {
    $hasil = [
      'id' => (int) $c['id'],
      'kode' => $c['kode'],
      'kamar' => $c['kamar'],
      'nama_tamu' => $c['nama_tamu'],
      'email_tamu' => $c['email_tamu'],
      'check_in_teks' => tanggal_id($c['check_in']),
      'check_out_teks' => tanggal_id($c['check_out']),
      'jumlah_unit' => (int) $c['jumlah_unit'],
      'dengan_asuransi' => (bool) $c['dengan_asuransi'],
      'subtotal' => (int) $c['subtotal'],
      'total' => (int) $c['total'],
      'alasan' => $c['alasan'],
      'status' => $c['status'],
      'status_booking' => $c['status_booking'],
      'diajukan' => tanggal_id($c['created_at'], true),
      'persen_refund' => $c['persen_refund'] !== null ? (int) $c['persen_refund'] : null,
      'jumlah_refund' => $c['jumlah_refund'] !== null ? (int) $c['jumlah_refund'] : null,
      'catatan_admin' => $c['catatan_admin'],
      'diproses_oleh' => $c['nama_staff'],
      'diproses_at' => $c['diproses_at'] ? tanggal_id($c['diproses_at'], true) : null,
    ];
    if ($c['status'] === 'PENDING') {
      $hasil['perkiraan_refund'] = hitung_refund((bool) $c['dengan_asuransi'], (int) $c['subtotal'], $c['check_in'], $c['created_at']);
    }
    return $hasil;
  }, $daftar));
}

// ============================== PUT: staff memproses ==============================
$id = query_int('id');
$aksi = input_teks('aksi');
$catatan = input_teks('catatan');

if (!in_array($aksi, ['terima', 'tolak'], true))
  json_error('Aksi harus "terima" atau "tolak".', 422);
if ($aksi === 'tolak' && mb_strlen($catatan) < 5) {
  json_error('Tuliskan alasan penolakan (minimal 5 karakter).', 422, ['catatan' => 'Wajib diisi saat menolak.']);
}

mulai_transaksi($conn);
try {
  $c = db_satu($conn, 'SELECT * FROM cancellations WHERE id = ? FOR UPDATE', 'i', [$id]);
  if (!$c)
    gagal_transaksi($conn, 'Pengajuan tidak ditemukan.', 404);
  if ($c['status'] !== 'PENDING')
    gagal_transaksi($conn, 'Pengajuan ini sudah diproses sebelumnya.', 409);

  $booking = db_satu($conn, 'SELECT * FROM bookings WHERE id = ? FOR UPDATE', 'i', [$c['booking_id']]);

  if ($aksi === 'tolak') {
    db_jalankan(
      $conn,
      "UPDATE cancellations SET status = 'REJECTED', catatan_admin = ?, diproses_oleh = ?, diproses_at = NOW() WHERE id = ?",
      'sii',
      [$catatan, $staff['id'], $id]
    );
    catat_aksi(
      $conn,
      $staff['id'],
      'PEMBATALAN_TOLAK',
      'bookings',
      (int) $booking['id'],
      ['kode' => $booking['kode'], 'catatan' => $catatan]
    );
    mysqli_commit($conn);
    json_ok(['id' => $id, 'status' => 'REJECTED']);
  }

  // ---- terima ----
  if ($booking['status'] !== 'CONFIRMED') {
    gagal_transaksi($conn, 'Booking sudah berstatus ' . $booking['status'] . ', tidak bisa dibatalkan. Tolak pengajuan ini.', 409);
  }

  $refund = hitung_refund((bool) $booking['dengan_asuransi'], (int) $booking['subtotal'], $booking['check_in'], $c['created_at']);
  $catatan = $catatan !== '' ? $catatan : "Refund {$refund['persen']}% ({$refund['keterangan']}) sebesar " . rupiah($refund['jumlah']);

  db_jalankan(
    $conn,
    "UPDATE cancellations SET status = 'APPROVED', persen_refund = ?, jumlah_refund = ?, catatan_admin = ?,
                                  diproses_oleh = ?, diproses_at = NOW() WHERE id = ?",
    'iisii',
    [$refund['persen'], $refund['jumlah'], $catatan, $staff['id'], $id]
  );

  // Status CANCELLED membuat stok otomatis kembali (tidak dihitung lagi di hitung_sisa_unit)
  db_jalankan($conn, "UPDATE bookings SET status = 'CANCELLED' WHERE id = ?", 'i', [$booking['id']]);

  if ($refund['jumlah'] > 0) {
    db_jalankan($conn, "UPDATE payments SET status = 'REFUNDED' WHERE booking_id = ?", 'i', [$booking['id']]);
  }

  catat_aksi($conn, $staff['id'], 'PEMBATALAN_TERIMA', 'bookings', (int) $booking['id'], [
    'kode' => $booking['kode'],
    'persen_refund' => $refund['persen'],
    'jumlah_refund' => $refund['jumlah'],
  ]);
  mysqli_commit($conn);
} catch (Throwable $e) {
  mysqli_rollback($conn);
  throw $e;
}

json_ok(['id' => $id, 'status' => 'APPROVED', 'refund' => $refund, 'catatan_admin' => $catatan]);