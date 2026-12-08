<?php
/**
 * UNIT TEST ATURAN BISNIS — Penanggung jawab: BACKEND 2
 * Jalankan dari terminal:  php tests/test_aturan_bisnis.php
 * (Tidak butuh database: hanya menguji fungsi hitung.)
 */
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/booking.php';
require_once __DIR__ . '/../includes/refund.php';

$lulus = 0;
$gagal = 0;
function uji(string $nama, $hasil, $harapan): void
{
  global $lulus, $gagal;
  if ($hasil === $harapan) {
    $lulus++;
    echo "  ✔ $nama\n";
  } else {
    $gagal++;
    echo "  ✘ $nama\n    harapan: " . var_export($harapan, true) . "\n    hasil  : " . var_export($hasil, true) . "\n";
  }
}

echo "Jumlah malam & tanggal\n";
uji('10 -> 12 Desember = 2 malam', hitung_malam('2026-12-10', '2026-12-12'), 2);
uji('Check-out sebelum check-in ditolak', validasi_tanggal('2030-01-05', '2030-01-03') !== null, true);
uji('Check-in kemarin ditolak', validasi_tanggal(date('Y-m-d', strtotime('-1 day')), date('Y-m-d', strtotime('+1 day'))) !== null, true);
uji('Lebih dari 14 malam ditolak', validasi_tanggal(date('Y-m-d'), date('Y-m-d', strtotime('+15 day'))) !== null, true);
uji('Tanggal valid diterima', validasi_tanggal(date('Y-m-d', strtotime('+1 day')), date('Y-m-d', strtotime('+3 day'))), null);
uji('Format tanggal salah ditolak', validasi_tanggal('10-12-2026', '2026-12-12') !== null, true);

echo "\nHarga\n";
uji(
  '850.000 x 2 malam x 1 unit tanpa asuransi',
  hitung_harga(850000, 2, 1, false),
  ['subtotal' => 1700000, 'biaya_asuransi' => 0, 'total' => 1700000]
);
uji(
  'Asuransi 10% dari subtotal',
  hitung_harga(850000, 2, 1, true),
  ['subtotal' => 1700000, 'biaya_asuransi' => 170000, 'total' => 1870000]
);

echo "\nRefund\n";
uji('Asuransi + diajukan H-4 -> 100%', hitung_refund(true, 1000000, '2026-12-10', '2026-12-06')['persen'], 100);
uji('Asuransi + diajukan H-3 -> 50%', hitung_refund(true, 1000000, '2026-12-10', '2026-12-07')['persen'], 50);
uji('Asuransi + diajukan H-1 -> 50%', hitung_refund(true, 1000000, '2026-12-10', '2026-12-09')['jumlah'], 500000);
uji('Tanpa asuransi -> 0%', hitung_refund(false, 1000000, '2026-12-10', '2026-12-01')['persen'], REFUND_TANPA_ASURANSI);
uji('Jam pengajuan diabaikan (pakai tanggal)', hitung_refund(true, 1000000, '2026-12-10', '2026-12-06 23:59:00')['persen'], 100);

echo "\nLain-lain\n";
uji('Kode booking berformat GLP-XXXXXX', (bool) preg_match('/^GLP-[2-9A-HJ-NP-Z]{6}$/', buat_kode_booking()), true);
uji('+62812... sama dengan 0812...', normalisasi_telepon('+62 812-3456-7890'), normalisasi_telepon('081234567890'));

echo "\nHasil: $lulus lulus, $gagal gagal\n";
exit($gagal > 0 ? 1 : 0);