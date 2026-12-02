<?php
/**
 * ATURAN REFUND PEMBATALAN (KELAS B — GLAMPING) — Penanggung jawab: BACKEND 2
 *
 * - Dengan asuransi, diajukan LEBIH DARI 3 hari sebelum check-in -> refund 100%
 * - Dengan asuransi, diajukan 3 hari atau kurang sebelum check-in -> refund 50%
 * - Tanpa asuransi -> REFUND_TANPA_ASURANSI (keputusan kelompok, default 0%)
 *
 * Dasar perhitungan = subtotal (harga kamar). Biaya asuransi tidak ikut dikembalikan.
 * Patokan hari = tanggal pengajuan pembatalan (bukan tanggal staff memproses),
 * agar user tidak dirugikan jika staff terlambat memproses.
 *
 * Ubah konstanta di bawah bila kelompok memutuskan lain, lalu catat di dokumentasi.
 */

const BATAS_HARI_REFUND_PENUH = 3;
const REFUND_TANPA_ASURANSI = 0;   // persen

/**
 * @return array ['persen' => int, 'jumlah' => int, 'hari_sebelum' => int, 'keterangan' => string]
 */
function hitung_refund(bool $dengan_asuransi, int $subtotal, string $check_in, ?string $tanggal_pengajuan = null): array
{
  $pengajuan = new DateTime(substr($tanggal_pengajuan ?? date('Y-m-d'), 0, 10));
  $tgl_check_in = new DateTime($check_in);
  // Selisih hari (negatif jika pengajuan setelah check-in)
  $hari_sebelum = (int) $pengajuan->diff($tgl_check_in)->format('%r%a');

  if (!$dengan_asuransi) {
    $persen = REFUND_TANPA_ASURANSI;
    $keterangan = 'Tanpa asuransi';
  } elseif ($hari_sebelum > BATAS_HARI_REFUND_PENUH) {
    $persen = 100;
    $keterangan = "Dengan asuransi, diajukan H-$hari_sebelum (lebih dari " . BATAS_HARI_REFUND_PENUH . ' hari)';
  } else {
    $persen = 50;
    $keterangan = "Dengan asuransi, diajukan H-$hari_sebelum (" . BATAS_HARI_REFUND_PENUH . ' hari atau kurang)';
  }

  return [
    'persen' => $persen,
    'jumlah' => (int) round($subtotal * $persen / 100),
    'hari_sebelum' => $hari_sebelum,
    'keterangan' => $keterangan,
  ];
}