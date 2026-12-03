<?php
/** HALAMAN DAFTAR AKUN — Penanggung jawab: FRONTEND 1 (proses di api/auth.php milik Backend 1) */
require_once __DIR__ . '/includes/bootstrap.php';

if (user_login()) {
    header('Location: ' . url('profil.php'));
    exit;
}

$judul = 'Daftar';
require __DIR__ . '/includes/header.php';
?>
<section class="container py-5" style="max-width: 480px">
    <h1 class="h3 mb-1">Buat akun</h1>
    <p class="text-secondary">Dengan akun, Anda bisa melihat riwayat reservasi dan mengajukan pembatalan. Sudah punya akun? <a href="<?= url('login.php') ?>">Masuk</a></p>

    <form id="form-register" class="card card-body border-0 shadow-sm" novalidate>
        <div class="alert alert-danger d-none form-alert" role="alert"></div>

        <div class="mb-3">
            <label for="nama" class="form-label">Nama lengkap</label>
            <input class="form-control" id="nama" name="nama" required minlength="2" maxlength="100" autocomplete="name">
            <div class="invalid-feedback"></div>
        </div>

        <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input type="email" class="form-control" id="email" name="email" required autocomplete="email">
            <div class="invalid-feedback"></div>
        </div>

        <div class="mb-3">
            <label for="telepon" class="form-label">Nomor HP <span class="text-secondary">(opsional)</span></label>
            <input type="tel" class="form-control" id="telepon" name="telepon" placeholder="081234567890" autocomplete="tel">
            <div class="invalid-feedback"></div>
        </div>

        <div class="mb-3">
            <label for="password" class="form-label">Password</label>
            <input type="password" class="form-control" id="password" name="password" required minlength="8" autocomplete="new-password">
            <div class="invalid-feedback"></div>
            <div class="form-text">Minimal 8 karakter, berisi huruf dan angka.</div>
        </div>

        <div class="mb-3">
            <label for="password2" class="form-label">Ulangi password</label>
            <input type="password" class="form-control" id="password2" name="password2" required autocomplete="new-password">
            <div class="invalid-feedback"></div>
        </div>

        <button type="submit" class="btn btn-primary w-100">Daftar</button>
    </form>
</section>
<?php
$scripts = ['assets/js/auth.js'];
require __DIR__ . '/includes/footer.php';



