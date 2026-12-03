<?php
/**
 * PROFIL & RIWAYAT BOOKING — Penanggung jawab: FRONTEND 1
 * API: bookings.php?mine=1 & cancellations.php (Backend 2), profil.php (Backend 1)
 */
require_once __DIR__ . '/includes/bootstrap.php';
$user = cek_login();

$judul = 'Profil & riwayat';
$menu = 'profil';
require __DIR__ . '/includes/header.php';
?>
<section class="container py-5">
    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body">
                    <h1 class="h5 mb-3">Profil saya</h1>
                    <form id="form-profil" novalidate>
                        <div class="alert alert-danger d-none form-alert" role="alert"></div>
                        <div class="mb-3">
                            <label for="p-nama" class="form-label small">Nama</label>
                            <input id="p-nama" name="nama" class="form-control" value="<?= e($user['nama']) ?>"
                                required>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="mb-3">
                            <label for="p-email" class="form-label small">Email</label>
                            <input id="p-email" class="form-control" value="<?= e($user['email']) ?>" disabled>
                            <div class="form-text">Email tidak dapat diubah.</div>
                        </div>
                        <div class="mb-3">
                            <label for="p-telepon" class="form-label small">No. HP</label>
                            <input id="p-telepon" name="telepon" type="tel" class="form-control"
                                value="<?= e($user['telepon'] ?? '') ?>" placeholder="081234567890">
                            <div class="invalid-feedback"></div>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm">Simpan perubahan</button>
                    </form>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h2 class="h6 mb-3">Ganti password</h2>
                    <form id="form-password" novalidate>
                        <div class="alert alert-danger d-none form-alert" role="alert"></div>
                        <div class="mb-3">
                            <label for="pw-lama" class="form-label small">Password lama</label>
                            <input id="pw-lama" name="password_lama" type="password" class="form-control"
                                autocomplete="current-password" required>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="mb-3">
                            <label for="pw-baru" class="form-label small">Password baru</label>
                            <input id="pw-baru" name="password_baru" type="password" class="form-control"
                                autocomplete="new-password" required>
                            <div class="invalid-feedback"></div>
                            <div class="form-text">Minimal 8 karakter, berisi huruf dan angka.</div>
                        </div>
                        <button type="submit" class="btn btn-outline-primary btn-sm">Ganti password</button>
                    </form>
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

<!-- Modal pengajuan pembatalan -->
<div class="modal fade" id="modal-batal" tabindex="-1" aria-labelledby="judul-batal" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" id="form-batal" novalidate>
            <div class="modal-header">
                <h3 class="modal-title h5" id="judul-batal">Batalkan reservasi</h3>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger d-none form-alert" role="alert"></div>
                <div id="isi-modal-batal" class="alert alert-light border small"></div>
                <label for="alasan" class="form-label">Alasan pembatalan</label>
                <textarea id="alasan" name="alasan" class="form-control" rows="3" required minlength="10"
                    maxlength="500"></textarea>
                <div class="invalid-feedback"></div>
                <div class="form-text">Pengajuan akan diperiksa staff. Statusnya bisa dilihat di halaman ini.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Kembali</button>
                <button type="submit" class="btn btn-danger" id="konfirmasi-batal">Ajukan pembatalan</button>
            </div>
        </form>
    </div>
</div>
<?php
$scripts = ['assets/js/profil.js'];
require __DIR__ . '/includes/footer.php';