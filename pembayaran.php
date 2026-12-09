<?php
/** HALAMAN PEMBAYARAN SIMULASI — Penanggung jawab: FRONTEND 1 (api/bookings.php & api/payments.php milik Backend 2) */
require_once __DIR__ . '/includes/bootstrap.php';

$judul = 'Pembayaran';
require __DIR__ . '/includes/header.php';
?>
<section class="container py-5" style="max-width: 640px">
    <div id="wadah-pembayaran" data-kode="<?= e($_GET['kode'] ?? '') ?>">
        <?= skeleton('daftar', 2) ?>
    </div>
</section>
<?php
$scripts = ['assets/js/pembayaran.js'];
require __DIR__ . '/includes/footer.php';
?>