<?php
/** HALAMAN LOGIN — Penanggung jawab: FRONTEND 1 (proses login di api/auth.php milik Backend 1) */
require_once __DIR__ . '/includes/bootstrap.php';

if ($u = user_login()) {
    header('Location: ' . (is_staff($u) ? url('dashboard/index.php') : url('profil.php')));
    exit;
}

$judul = 'Masuk';
require __DIR__ . '/includes/header.php';
?>
<section class="container py-5" style="max-width: 440px">
    <h1 class="h3 mb-1">Masuk</h1>
    <p class="text-secondary">Belum punya akun? <a href="<?= url('register.php') ?>">Daftar di sini</a></p>

    <form id="form-login" class="card card-body border-0 shadow-sm" novalidate>
        <div class="alert alert-danger d-none form-alert" role="alert"></div>
        <input type="hidden" name="next" value="<?= e($_GET['next'] ?? '') ?>">

        <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input type="email" class="form-control" id="email" name="email" required autocomplete="email">
            <div class="invalid-feedback"></div>
        </div>

        <div class="mb-3">
            <label for="password" class="form-label">Password</label>
            <input type="password" class="form-control" id="password" name="password" required autocomplete="current-password">
            <div class="invalid-feedback"></div>
        </div>

        <button type="submit" class="btn btn-primary w-100">Masuk</button>
    </form>

    <details class="small text-secondary mt-3">
        <summary>Akun demo</summary>
        admin@demo.test / Admin#2026 · staff@demo.test / Staff#2026 · user@demo.test / User#2026
    </details>
</section>
<?php
$scripts = ['assets/js/auth.js'];
require __DIR__ . '/includes/footer.php';
?>