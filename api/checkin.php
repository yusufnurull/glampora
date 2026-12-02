<?php
/**
 * API CHECK-IN — Penanggung jawab: BACKEND 2
 *
 * POST api/checkin.php   {kode, kontak}     kontak = email ATAU nomor telepon pemesan
 *
 * Hasil `status_checkin`:
 *  - BERHASIL        : hari ini dalam masa menginap -> status booking menjadi CHECKED_IN
 *  - SUDAH_CHECKIN   : booking sudah check-in sebelumnya (kartu ditampilkan lagi)
 *  - BELUM_WAKTUNYA  : booking valid, tapi tanggal check-in belum tiba (kartu tetap ditampilkan)
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/booking.php';

api_mulai(['POST']);
perbarui_status_otomatis($conn);

// Batasi tebakan kode: maksimal 10 percobaan gagal per 10 menit per sesi
$gagal = $_SESSION['checkin_gagal'] ?? ['jumlah' => 0, 'mulai' => time()];
if (time() - $gagal['mulai'] > 600)
  $gagal = ['jumlah' => 0, 'mulai' => time()];
if ($gagal['jumlah'] >= 10)
  json_error('Terlalu banyak percobaan. Coba lagi dalam beberapa menit.', 429);

$kode = strtoupper(input_teks('kode'));
$kontak = input_teks('kontak');
if ($kode === '' || $kontak === '')
  json_error('Kode booking dan email/telepon wajib diisi.', 422);

$booking = db_satu(
  $conn,
  'SELECT b.*, r.nama AS nama_kamar, r.fasilitas FROM bookings b JOIN room_types r ON r.id = b.room_type_id WHERE b.kode = ?',
  's',
  [$kode]
);

$cocok = $booking && (
  strtolower($kontak) === strtolower($booking['email_tamu'])
  || (strlen(preg_replace('/\D/', '', $kontak)) >= 8
    && normalisasi_telepon($kontak) === normalisasi_telepon($booking['telepon_tamu']))
);
if (!$cocok) {
  $gagal['jumlah']++;
  $_SESSION['checkin_gagal'] = $gagal;
  json_error('Kode booking atau email/telepon tidak cocok.', 404);
}

$hari_ini = date('Y-m-d');
switch ($booking['status']) {
  case 'PENDING_PAYMENT':
    json_error('Booking ini belum dibayar. Selesaikan pembayaran terlebih dahulu.', 409);
  case 'CANCELLED':
    json_error('Booking ini sudah dibatalkan.', 409);
  case 'COMPLETED':
    json_error('Masa menginap booking ini sudah selesai.', 409);
  case 'CHECKED_IN':
    $status_checkin = 'SUDAH_CHECKIN';
    break;
  case 'CONFIRMED':
    if ($hari_ini < $booking['check_in']) {
      $status_checkin = 'BELUM_WAKTUNYA';
    } else {
      db_jalankan($conn, "UPDATE bookings SET status = 'CHECKED_IN', checked_in_at = NOW() WHERE id = ?", 'i', [$booking['id']]);
      $booking['status'] = 'CHECKED_IN';
      $status_checkin = 'BERHASIL';
    }
    break;
}

unset($_SESSION['checkin_gagal']);

json_ok(format_booking($booking) + [
  'status_checkin' => $status_checkin,
  'qr_teks' => $booking['kode'],
  'fasilitas' => array_values(array_filter(array_map('trim', explode(',', (string) $booking['fasilitas'])))),
]);