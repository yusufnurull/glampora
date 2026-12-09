<?php
/**
 * API CEK KETERSEDIAAN & HARGA — Penanggung jawab: BACKEND 2
 *
 * GET api/availability.php?room_type_id=1&check_in=2026-12-10&check_out=2026-12-12&unit=1&asuransi=1
 *
 * Response data:
 *  { tersedia, cukup, malam, tarif_per_malam, subtotal, biaya_asuransi, total, kamar:{...} }
 *
 * Dipanggil Frontend 1 (AJAX) setiap kali isian form reservasi berubah.
 *
 * MODE KALENDER:
 * GET api/availability.php?room_type_id=1&bulan=2026-12
 *  { bulan, total_stok, batas_sedikit, hari: [ {tanggal, sisa, status}, ... ] }
 *  status: LEWAT (sebelum hari ini) | PENUH (sisa 0) | SEDIKIT (sisa <= batas_sedikit) | TERSEDIA
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/booking.php';

api_mulai(['GET']);

$room_type_id = query_int('room_type_id');
$check_in = $_GET['check_in'] ?? '';
$check_out = $_GET['check_out'] ?? '';
$unit = max(1, query_int('unit'));
$asuransi = filter_var($_GET['asuransi'] ?? false, FILTER_VALIDATE_BOOLEAN);

$kamar = db_satu(
  $conn,
  'SELECT id, nama, kapasitas, total_stok, tarif_per_malam FROM room_types WHERE id = ? AND is_active = 1',
  'i',
  [$room_type_id]
);
if (!$kamar)
  json_error('Jenis kamar tidak ditemukan.', 404);

// ---------- Mode kalender: sisa unit tiap malam dalam satu bulan ----------
if (isset($_GET['bulan'])) {
  $bulan = (string) $_GET['bulan'];
  if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan))
    json_error('Format bulan harus YYYY-MM.', 422, ['bulan' => 'Format bulan harus YYYY-MM.']);

  $awal = new DateTime($bulan . '-01');
  $bulan_ini = new DateTime(date('Y-m-01'));
  if ($awal < $bulan_ini || $awal > (clone $bulan_ini)->modify('+12 months'))
    json_error('Bulan harus antara bulan ini dan 12 bulan ke depan.', 422, ['bulan' => 'Bulan di luar jangkauan.']);

  $akhir = (clone $awal)->modify('+1 month');
  $per_malam = sisa_per_malam($conn, $room_type_id, $awal->format('Y-m-d'), $akhir->format('Y-m-d'));
  $stok = (int) $kamar['total_stok'];
  $batas_sedikit = max(1, (int) ceil($stok * 0.3));   // "tinggal sedikit" = 30% stok atau kurang
  $hari_ini = date('Y-m-d');

  $hari = [];
  foreach ($per_malam as $tgl => $sisa) {
    $status = $tgl < $hari_ini ? 'LEWAT' : ($sisa === 0 ? 'PENUH' : ($sisa <= $batas_sedikit ? 'SEDIKIT' : 'TERSEDIA'));
    $hari[] = ['tanggal' => $tgl, 'sisa' => $tgl < $hari_ini ? null : $sisa, 'status' => $status];
  }

  json_ok([
    'bulan' => $bulan,
    'total_stok' => $stok,
    'batas_sedikit' => $batas_sedikit,
    'hari' => $hari,
  ]);
}

if ($pesan = validasi_tanggal($check_in, $check_out))
  json_error($pesan, 422, ['tanggal' => $pesan]);

$tersedia = hitung_sisa_unit($conn, $room_type_id, $check_in, $check_out);
$malam = hitung_malam($check_in, $check_out);

json_ok([
  'tersedia' => $tersedia,
  'cukup' => $unit <= $tersedia,
  'unit' => $unit,
  'malam' => $malam,
  'tarif_per_malam' => (int) $kamar['tarif_per_malam'],
  'persen_asuransi' => PERSEN_ASURANSI,
] + hitung_harga((int) $kamar['tarif_per_malam'], $malam, $unit, $asuransi) + [
  'kamar' => ['id' => (int) $kamar['id'], 'nama' => $kamar['nama'], 'kapasitas' => (int) $kamar['kapasitas']],
]);