<?php
/**
 * API BOOKING — Penanggung jawab: BACKEND 2
 *
 * POST api/bookings.php                      -> buat booking baru (status PENDING_PAYMENT)
 *      {room_type_id, check_in, check_out, jumlah_unit, nama_tamu, email_tamu, telepon_tamu, dengan_asuransi}
 * GET  api/bookings.php?kode=GLP-XXXXXX      -> detail satu booking (pemilik / staff / tamu di sesi yang sama)
 * GET  api/bookings.php?mine=1               -> riwayat booking milik user login (+ status pembatalan)
 * GET  api/bookings.php?status=&dari=&sampai=&q=&halaman=   -> tabel transaksi (staff/admin)
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/booking.php';
require_once __DIR__ . '/../includes/refund.php';

$method = api_mulai(['GET', 'POST']);
perbarui_status_otomatis($conn);

$SQL_BOOKING = 'SELECT b.*, r.nama AS nama_kamar FROM bookings b JOIN room_types r ON r.id = b.room_type_id';

/** Tambahkan info pembatalan & apakah booking masih bisa dibatalkan. */
function lengkapi_pembatalan(array $b): array
{
  $hasil = format_booking($b);
  $hasil['pembatalan'] = $b['c_id'] ? [
    'id' => (int) $b['c_id'],
    'status' => $b['c_status'],
    'alasan' => $b['c_alasan'],
    'persen_refund' => $b['c_persen'] !== null ? (int) $b['c_persen'] : null,
    'jumlah_refund' => $b['c_jumlah'] !== null ? (int) $b['c_jumlah'] : null,
    'catatan_admin' => $b['c_catatan'],
    'diajukan' => tanggal_id($b['c_created'], true),
  ] : null;
  // Boleh dibatalkan: sudah dibayar, belum ada pengajuan, dan check-in belum tiba
  $hasil['bisa_dibatalkan'] = $b['status'] === 'CONFIRMED' && !$b['c_id'] && $b['check_in'] > date('Y-m-d');
  if ($hasil['bisa_dibatalkan']) {
    $hasil['perkiraan_refund'] = hitung_refund((bool) $b['dengan_asuransi'], (int) $b['subtotal'], $b['check_in']);
  }
  return $hasil;
}

// ============================== GET ==============================
if ($method === 'GET') {
  // ---- Detail satu booking (halaman pembayaran) ----
  if (!empty($_GET['kode'])) {
    $b = db_satu($conn, $SQL_BOOKING . ' WHERE b.kode = ?', 's', [strtoupper(trim($_GET['kode']))]);
    if (!$b || !boleh_akses_booking($b))
      json_error('Booking tidak ditemukan.', 404);
    json_ok(format_booking($b));
  }

  $SQL_DENGAN_BATAL = 'SELECT b.*, r.nama AS nama_kamar, c.id AS c_id, c.status AS c_status, c.alasan AS c_alasan,
            c.persen_refund AS c_persen, c.jumlah_refund AS c_jumlah, c.catatan_admin AS c_catatan, c.created_at AS c_created
         FROM bookings b JOIN room_types r ON r.id = b.room_type_id LEFT JOIN cancellations c ON c.booking_id = b.id';

  // ---- Riwayat milik user (halaman profil) ----
  if (!empty($_GET['mine'])) {
    $user = api_butuh_login();
    $daftar = db_semua($conn, $SQL_DENGAN_BATAL . ' WHERE b.user_id = ? ORDER BY b.check_in DESC', 'i', [$user['id']]);
    json_ok(array_map('lengkapi_pembatalan', $daftar));
  }

  // ---- Tabel transaksi (dashboard staff) ----
  api_butuh_role(['ADMIN', 'STAFF']);
  $where = ' WHERE 1 = 1';
  $tipe = '';
  $param = [];
  $STATUS = ['PENDING_PAYMENT', 'CONFIRMED', 'CHECKED_IN', 'COMPLETED', 'CANCELLED'];
  if (in_array($_GET['status'] ?? '', $STATUS, true)) {
    $where .= ' AND b.status = ?';
    $tipe .= 's';
    $param[] = $_GET['status'];
  }
  if (tanggal_valid($_GET['dari'] ?? null)) {
    $where .= ' AND b.check_in >= ?';
    $tipe .= 's';
    $param[] = $_GET['dari'];
  }
  if (tanggal_valid($_GET['sampai'] ?? null)) {
    $where .= ' AND b.check_in <= ?';
    $tipe .= 's';
    $param[] = $_GET['sampai'];
  }
  if (!empty($_GET['q'])) {
    $where .= ' AND (b.kode LIKE ? OR b.nama_tamu LIKE ? OR b.email_tamu LIKE ?)';
    $tipe .= 'sss';
    $cari = '%' . trim($_GET['q']) . '%';
    array_push($param, $cari, $cari, $cari);
  }
  $per_halaman = 15;
  $halaman = max(1, query_int('halaman'));
  $total = (int) db_satu($conn, 'SELECT COUNT(*) AS n FROM bookings b' . $where, $tipe, $param)['n'];
  $daftar = db_semua(
    $conn,
    $SQL_DENGAN_BATAL . $where . ' ORDER BY b.created_at DESC LIMIT ' . $per_halaman . ' OFFSET ' . (($halaman - 1) * $per_halaman),
    $tipe,
    $param
  );

  json_ok([
    'total' => $total,
    'halaman' => $halaman,
    'jumlah_halaman' => max(1, (int) ceil($total / $per_halaman)),
    'booking' => array_map('lengkapi_pembatalan', $daftar),
  ]);
}

// ============================== POST: buat booking ==============================
$user = user_login();

$room_type_id = input_int('room_type_id');
$check_in = input_teks('check_in');
$check_out = input_teks('check_out');
$unit = input_int('jumlah_unit');
$nama = input_teks('nama_tamu');
$email = strtolower(input_teks('email_tamu'));
$telepon = input_teks('telepon_tamu');
$asuransi = input_bool('dengan_asuransi');

// 1. Validasi input (selalu di server, walaupun frontend sudah memvalidasi)
$errors = [];
if ($room_type_id < 1)
  $errors['room_type_id'] = 'Pilih jenis kamar.';
if ($pesan = validasi_tanggal($check_in, $check_out))
  $errors['tanggal'] = $pesan;
if ($unit < 1 || $unit > 20)
  $errors['jumlah_unit'] = 'Jumlah unit 1–20.';
if (mb_strlen($nama) < 2 || mb_strlen($nama) > 100)
  $errors['nama_tamu'] = 'Nama 2–100 karakter.';
if (!filter_var($email, FILTER_VALIDATE_EMAIL))
  $errors['email_tamu'] = 'Format email tidak valid.';
if (!telepon_valid($telepon))
  $errors['telepon_tamu'] = 'Nomor HP tidak valid (contoh: 081234567890).';
if ($errors)
  json_error(reset($errors), 422, $errors);

// 2. Cek stok & simpan dalam SATU transaksi agar dua orang tidak bisa memesan unit terakhir bersamaan
mulai_transaksi($conn);
try {
  // Kunci baris kamar: transaksi lain untuk kamar yang sama harus menunggu sampai ini selesai
  $kamar = db_satu($conn, 'SELECT * FROM room_types WHERE id = ? AND is_active = 1 FOR UPDATE', 'i', [$room_type_id]);
  if (!$kamar)
    gagal_transaksi($conn, 'Jenis kamar tidak ditemukan.', 404);

  $sisa = hitung_sisa_unit($conn, $room_type_id, $check_in, $check_out);
  if ($unit > $sisa) {
    gagal_transaksi(
      $conn,
      $sisa === 0 ? 'Maaf, kamar sudah penuh pada tanggal tersebut.' : "Maaf, hanya tersisa $sisa unit pada tanggal tersebut.",
      409,
      ['jumlah_unit' => "Sisa $sisa unit."]
    );
  }

  $harga = hitung_harga((int) $kamar['tarif_per_malam'], hitung_malam($check_in, $check_out), $unit, $asuransi);

  // 3. Simpan; ulangi dengan kode baru jika kode kebetulan sudah dipakai (sangat jarang)
  for ($percobaan = 1; ; $percobaan++) {
    $kode = buat_kode_booking();
    try {
      db_jalankan(
        $conn,
        'INSERT INTO bookings (kode, user_id, room_type_id, check_in, check_out, jumlah_unit, nama_tamu, email_tamu,
                                       telepon_tamu, dengan_asuransi, biaya_asuransi, subtotal, total)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        'siississsiiii',
        [
          $kode,
          $user['id'] ?? null,
          $room_type_id,
          $check_in,
          $check_out,
          $unit,
          $nama,
          $email,
          $telepon,
          (int) $asuransi,
          $harga['biaya_asuransi'],
          $harga['subtotal'],
          $harga['total']
        ]
      );
      break;
    } catch (mysqli_sql_exception $e) {
      if ($e->getCode() !== 1062 || $percobaan >= 5)
        throw $e;   // 1062 = duplicate key
    }
  }
  $booking_id = mysqli_insert_id($conn);
  mysqli_commit($conn);
} catch (Throwable $e) {
  mysqli_rollback($conn);
  throw $e;
}

// Pengunjung tanpa login tetap bisa membuka halaman pembayaran booking-nya di sesi ini
if (!$user) {
  $_SESSION['booking_tamu'][] = $kode;
}

$booking = db_satu($conn, $SQL_BOOKING . ' WHERE b.id = ?', 'i', [$booking_id]);
json_ok(format_booking($booking) + ['redirect' => url('pembayaran.php?kode=' . urlencode($kode))], 201);