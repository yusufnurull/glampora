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