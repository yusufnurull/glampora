<?php
/**
 * LOGIKA RESERVASI — Penanggung jawab: BACKEND 2
 *
 * Aturan:
 * - Tanggal check-out bersifat eksklusif: check-in 10, check-out 12 = 2 malam (malam tgl 10 & 11).
 * - Booking yang "memegang" stok: CONFIRMED, CHECKED_IN, dan PENDING_PAYMENT yang belum lewat
 *   BATAS_BAYAR_MENIT. Booking CANCELLED/COMPLETED tidak dihitung, jadi stoknya otomatis kembali.
 * - Sisa unit = total stok - pemakaian TERBANYAK pada salah satu malam di rentang yang diminta.
 */

const BATAS_BAYAR_MENIT = 30;    // booking yang belum dibayar akan kedaluwarsa
const MAKS_MALAM = 14;    // lama menginap maksimal per booking
const MAKS_HARI_KE_DEPAN = 365;  // pemesanan paling jauh 1 tahun ke depan
const PERSEN_ASURANSI = 10;    // biaya asuransi = 10% dari subtotal

/**
 * Validasi rentang tanggal menginap.
 * Mengembalikan pesan error (string) atau null jika valid.
 */
function validasi_tanggal(?string $check_in, ?string $check_out): ?string
{
  if (!tanggal_valid($check_in) || !tanggal_valid($check_out)) {
    return 'Format tanggal tidak valid.';
  }
  $hari_ini = date('Y-m-d');
  if ($check_in < $hari_ini) {
    return 'Tanggal check-in tidak boleh sebelum hari ini.';
  }
  if ($check_out <= $check_in) {
    return 'Tanggal check-out harus setelah tanggal check-in.';
  }
  if (hitung_malam($check_in, $check_out) > MAKS_MALAM) {
    return 'Lama menginap maksimal ' . MAKS_MALAM . ' malam.';
  }
  if ($check_in > date('Y-m-d', strtotime('+' . MAKS_HARI_KE_DEPAN . ' day'))) {
    return 'Pemesanan paling jauh 1 tahun ke depan.';
  }
  return null;
}

/** Jumlah malam menginap. */
function hitung_malam(string $check_in, string $check_out): int
{
  return (int) (new DateTime($check_in))->diff(new DateTime($check_out))->days;
}

/**
 * Perbarui status booking secara otomatis. Dipanggil di awal API booking, check-in, dan
 * pembatalan agar data selalu bersih (tanpa perlu cron job):
 * - PENDING_PAYMENT yang lewat batas waktu bayar        -> CANCELLED
 * - CONFIRMED / CHECKED_IN yang tanggal check-out-nya lewat -> COMPLETED
 */
function perbarui_status_otomatis(mysqli $conn): void
{
  db_jalankan(
    $conn,
    "UPDATE bookings SET status = 'CANCELLED'
         WHERE status = 'PENDING_PAYMENT' AND created_at < NOW() - INTERVAL ? MINUTE",
    'i',
    [BATAS_BAYAR_MENIT]
  );
  db_jalankan(
    $conn,
    "UPDATE bookings SET status = 'COMPLETED'
         WHERE status IN ('CONFIRMED', 'CHECKED_IN') AND check_out < CURDATE()"
  );
}

/**
 * Mulai transaksi dengan isolasi READ COMMITTED: setelah baris kamar dikunci (FOR UPDATE),
 * query berikutnya pasti melihat booking terbaru yang sudah di-commit transaksi lain.
 */
function mulai_transaksi(mysqli $conn): void
{
  mysqli_query($conn, 'SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
  mysqli_begin_transaction($conn);
}

/** Batalkan transaksi lalu kirim pesan error ke frontend. */
function gagal_transaksi(mysqli $conn, string $pesan, int $kode = 400, array $errors = []): void
{
  mysqli_rollback($conn);
  json_error($pesan, $kode, $errors);
}

/**
 * Sisa unit untuk SETIAP malam dalam rentang [$dari, $sampai).
 * Kembalian: ['2026-12-10' => 3, '2026-12-11' => 0, ...]
 * Dipakai oleh hitung_sisa_unit() (cek stok saat booking) dan kalender ketersediaan,
 * sehingga keduanya pasti memberi angka yang sama.
 *
 * Booking yang dihitung memakai stok: CONFIRMED, CHECKED_IN, dan PENDING_PAYMENT
 * yang belum lewat batas bayar. Malam check-out tidak dihitung (tamu sudah pergi).
 */
function sisa_per_malam(mysqli $conn, int $room_type_id, string $dari, string $sampai, int $kecuali_booking_id = 0): array
{
  $kamar = db_satu($conn, 'SELECT total_stok FROM room_types WHERE id = ? AND is_active = 1', 'i', [$room_type_id]);
  $stok = $kamar ? (int) $kamar['total_stok'] : 0;

  // Booking yang tanggalnya beririsan: booking.check_in < sampai DAN booking.check_out > dari
  $bookings = $kamar ? db_semua(
    $conn,
    "SELECT check_in, check_out, jumlah_unit FROM bookings
         WHERE room_type_id = ? AND id <> ?
           AND check_in < ? AND check_out > ?
           AND (status IN ('CONFIRMED', 'CHECKED_IN')
                OR (status = 'PENDING_PAYMENT' AND created_at >= NOW() - INTERVAL ? MINUTE))",
    'iissi',
    [$room_type_id, $kecuali_booking_id, $sampai, $dari, BATAS_BAYAR_MENIT]
  ) : [];

  $hasil = [];
  $malam = new DateTime($dari);
  $akhir = new DateTime($sampai);
  while ($malam < $akhir) {
    $tgl = $malam->format('Y-m-d');
    $terpakai = 0;
    foreach ($bookings as $b) {
      if ($b['check_in'] <= $tgl && $b['check_out'] > $tgl) {
        $terpakai += (int) $b['jumlah_unit'];
      }
    }
    $hasil[$tgl] = max(0, $stok - $terpakai);
    $malam->modify('+1 day');
  }
  return $hasil;
}

/**
 * Sisa unit yang bisa dipesan untuk SELURUH rentang tanggal = sisa di malam tersibuk.
 *
 * Contoh: stok 2, booking A (10–11) 1 unit, booking B (12–13) 1 unit.
 * Diminta 10–13: malam 10 terpakai 1, malam 11 terpakai 0, malam 12 terpakai 1
 * -> sisa per malam 1, 2, 1 -> sisa 1 (bukan 0, karena A dan B tidak pernah di malam yang sama).
 */
function hitung_sisa_unit(mysqli $conn, int $room_type_id, string $check_in, string $check_out, int $kecuali_booking_id = 0): int
{
  $per_malam = sisa_per_malam($conn, $room_type_id, $check_in, $check_out, $kecuali_booking_id);
  return $per_malam ? min($per_malam) : 0;
}

/** Hitung rincian harga. Selalu dihitung di server, jangan percaya angka dari frontend. */
function hitung_harga(int $tarif_per_malam, int $malam, int $unit, bool $asuransi): array
{
  $subtotal = $tarif_per_malam * $malam * $unit;
  $biaya_asuransi = $asuransi ? (int) round($subtotal * PERSEN_ASURANSI / 100) : 0;
  return [
    'subtotal' => $subtotal,
    'biaya_asuransi' => $biaya_asuransi,
    'total' => $subtotal + $biaya_asuransi,
  ];
}

/** Buat kode booking acak, mis. GLP-7X2K9Q (tanpa huruf/angka mirip seperti 0/O, 1/I). */
function buat_kode_booking(): string
{
  $huruf = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';
  $kode = '';
  for ($i = 0; $i < 6; $i++) {
    $kode .= $huruf[random_int(0, strlen($huruf) - 1)];
  }
  return 'GLP-' . $kode;
}

/** Batas waktu bayar suatu booking (string datetime). */
function batas_bayar(string $created_at): string
{
  return date('Y-m-d H:i:s', strtotime($created_at . ' +' . BATAS_BAYAR_MENIT . ' minute'));
}

/** Normalisasi nomor HP agar 0812... dan +62812... dianggap sama. */
function normalisasi_telepon(string $telepon): string
{
  $angka = preg_replace('/\D/', '', $telepon);
  return str_starts_with($angka, '62') ? '0' . substr($angka, 2) : $angka;
}

/**
 * Cek apakah user/pengunjung saat ini boleh melihat booking tertentu:
 * - pemiliknya (user login), staff/admin, atau
 * - pengunjung tanpa login yang membuat booking itu di sesi ini.
 */
function boleh_akses_booking(array $booking): bool
{
  $user = user_login();
  if (is_staff($user))
    return true;
  if ($user && (int) $booking['user_id'] === $user['id'])
    return true;
  return in_array($booking['kode'], $_SESSION['booking_tamu'] ?? [], true);
}

/** Bentuk data booking untuk response API. */
function format_booking(array $b): array
{
  $hasil = [
    'id' => (int) $b['id'],
    'kode' => $b['kode'],
    'kamar' => $b['nama_kamar'] ?? null,
    'room_type_id' => (int) $b['room_type_id'],
    'check_in' => $b['check_in'],
    'check_out' => $b['check_out'],
    'check_in_teks' => tanggal_id($b['check_in']),
    'check_out_teks' => tanggal_id($b['check_out']),
    'malam' => hitung_malam($b['check_in'], $b['check_out']),
    'jumlah_unit' => (int) $b['jumlah_unit'],
    'nama_tamu' => $b['nama_tamu'],
    'email_tamu' => $b['email_tamu'],
    'telepon_tamu' => $b['telepon_tamu'],
    'dengan_asuransi' => (bool) $b['dengan_asuransi'],
    'biaya_asuransi' => (int) $b['biaya_asuransi'],
    'subtotal' => (int) $b['subtotal'],
    'total' => (int) $b['total'],
    'status' => $b['status'],
    'created_at' => $b['created_at'],
    'dibuat_teks' => tanggal_id($b['created_at'], true),
  ];
  if ($b['status'] === 'PENDING_PAYMENT') {
    $hasil['batas_bayar'] = batas_bayar($b['created_at']);
  }
  return $hasil;
}