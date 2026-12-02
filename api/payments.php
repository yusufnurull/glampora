<?php
/**
 * API PEMBAYARAN SIMULASI — Penanggung jawab: BACKEND 2
 *
 * POST api/payments.php   {kode}
 *
 * Tidak ada uang sungguhan: pembayaran langsung dianggap berhasil (sandbox/dummy).
 * Hanya booking PENDING_PAYMENT yang belum lewat batas waktu bayar yang bisa dibayar.
 * Berhasil -> payment PAID, booking CONFIRMED.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/booking.php';

api_mulai(['POST']);

$kode = strtoupper(input_teks('kode'));
if ($kode === '')
  json_error('Kode booking wajib diisi.', 422);

mulai_transaksi($conn);
try {
  $booking = db_satu($conn, 'SELECT * FROM bookings WHERE kode = ? FOR UPDATE', 's', [$kode]);
  if (!$booking || !boleh_akses_booking($booking))
    gagal_transaksi($conn, 'Booking tidak ditemukan.', 404);

  if ($booking['status'] !== 'PENDING_PAYMENT') {
    $pesan = [
      'CONFIRMED' => 'Booking ini sudah dibayar.',
      'CHECKED_IN' => 'Booking ini sudah dibayar dan sudah check-in.',
      'COMPLETED' => 'Booking ini sudah selesai.',
      'CANCELLED' => 'Booking ini sudah dibatalkan.',
    ][$booking['status']];
    gagal_transaksi($conn, $pesan, 409);
  }

  if (date('Y-m-d H:i:s') > batas_bayar($booking['created_at'])) {
    db_jalankan($conn, "UPDATE bookings SET status = 'CANCELLED' WHERE id = ?", 'i', [$booking['id']]);
    mysqli_commit($conn);
    json_error('Batas waktu pembayaran (' . BATAS_BAYAR_MENIT . ' menit) sudah lewat. Silakan buat reservasi baru.', 410);
  }

  $referensi = 'SIM-' . date('YmdHis') . '-' . random_int(100, 999);
  db_jalankan(
    $conn,
    "INSERT INTO payments (booking_id, jumlah, metode, status, referensi, paid_at)
         VALUES (?, ?, 'SIMULASI', 'PAID', ?, NOW())",
    'iis',
    [$booking['id'], $booking['total'], $referensi]
  );
  db_jalankan($conn, "UPDATE bookings SET status = 'CONFIRMED' WHERE id = ?", 'i', [$booking['id']]);

  mysqli_commit($conn);
} catch (Throwable $e) {
  mysqli_rollback($conn);
  throw $e;
}

json_ok([
  'kode' => $kode,
  'status' => 'CONFIRMED',
  'referensi' => $referensi,
  'jumlah' => (int) $booking['total'],
]);