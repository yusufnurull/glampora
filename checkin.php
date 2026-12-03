<?php
/** CHECK-IN TAMU — Penanggung jawab: FRONTEND 1 (api/checkin.php milik Backend 2) */
require_once __DIR__ . '/includes/bootstrap.php';

$judul = 'Check-in';
$menu = 'checkin';
require __DIR__ . '/includes/header.php';
?>
<section class="container py-5" style="max-width: 720px">
    <div class="no-print">
        <h1 class="h3 mb-1">Check-in tamu</h1>
        <p class="text-secondary mb-4">Masukkan kode booking dan email atau nomor HP yang dipakai saat memesan.</p>

        <form id="form-checkin" class="card border-0 shadow-sm mb-4" novalidate>
            <div class="card-body">
                <div class="alert alert-danger d-none form-alert" role="alert"></div>
                <div class="mb-3">
                    <label for="kode" class="form-label">Kode booking</label>
                    <input id="kode" name="kode" class="form-control text-uppercase" required placeholder="GLP-XXXXXX">
                    <div class="invalid-feedback"></div>
                </div>
                <div class="mb-3">
                    <label for="kontak" class="form-label">Email atau nomor HP</label>
                    <input id="kontak" name="kontak" class="form-control" required
                        placeholder="tamu@contoh.test atau 0812...">
                    <div class="invalid-feedback"></div>
                </div>
                <button type="submit" class="btn btn-primary w-100">Check-in sekarang</button>
            </div>
        </form>
    </div>

    <div id="hasil-checkin" aria-live="polite"></div>
</section>
<?php
$scripts_cdn = ['https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js'];
$scripts = ['assets/js/checkin.js'];
require __DIR__ . '/includes/footer.php';