<?php
/** PROFIL & RIWAYAT BOOKING — Penanggung jawab: FRONTEND 1 (api/bookings.php & api/cancel.php milik Backend 2) */
require_once __DIR__ . '/includes/bootstrap.php';

$user = user_login();
if (!$user) {
    header('Location: ' . url('login.php?next=' . urlencode(url('profil.php'))));
    exit;
}

$judul = 'Profil & riwayat';
$menu = 'profil';
require __DIR__ . '/includes/header.php';
?>
<section class="container py-5">
    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h1 class="h5 mb-3">Profil saya</h1>
                    <dl class="row small mb-3">
                        <dt class="col-4 text-secondary fw-normal">Nama</dt>
                        <dd class="col-8"><?= e($user['nama']) ?></dd>
                        <dt class="col-4 text-secondary fw-normal">Email</dt>
                        <dd class="col-8 text-break"><?= e($user['email']) ?></dd>
                        <dt class="col-4 text-secondary fw-normal">No. HP</dt>
                        <dd class="col-8"><?= e($user['telepon'] ?: '-') ?></dd>
                    </dl>
                    <a href="<?= url('logout.php') ?>" class="btn btn-outline-secondary btn-sm">Keluar</a>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <h2 class="h4 mb-3">Riwayat reservasi</h2>
            <div id="daftar-riwayat">
                <div class="text-center py-5">
                    <span class="spinner-border" aria-hidden="true"></span>
                    <span class="visually-hidden">Memuat</span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Modal konfirmasi pembatalan -->
<div class="modal fade" id="modal-batal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title h5">Batalkan reservasi</h3>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body" id="isi-modal-batal"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Kembali</button>
                <button type="button" class="btn btn-danger" id="konfirmasi-batal">Ya, batalkan</button>
            </div>
        </div>
    </div>
</div>
<?php
$scripts = ['assets/js/profil.js'];
require __DIR__ . '/includes/footer.php';
?>