<?php
/** LANDING PAGE — Penanggung jawab: FRONTEND 1 (daftar kamar & artikel dimuat lewat AJAX) */
require_once __DIR__ . '/includes/bootstrap.php';

$judul = 'Beranda';
$menu = 'beranda';
require __DIR__ . '/includes/header.php';
?>
<?php $hero_slides = ['hero-lembang.png', 'hero-lembang-2.png', 'hero-lembang-3.png', 'hero-lembang-4.png']; ?>
<section class="hero">
    <div class="hero-slides" aria-hidden="true">
        <?php foreach ($hero_slides as $i => $gbr): ?>
            <div class="hero-slide<?= $i === 0 ? ' active' : '' ?>"
                style="background-image: url('<?= e(url('assets/img/' . $gbr)) ?>')"></div>
        <?php endforeach; ?>
    </div>
    <div class="container position-relative" style="z-index: 2">
        <p class="text-uppercase small fw-semibold mb-2" style="letter-spacing:.1em">Glamping di Lembang</p>
        <h1 class="display-5 fw-bold">Bangun pagi di atas kabut, tanpa repot berkemah</h1>
        <p class="lead my-4">Tenda safari, bubble dome, dan kabin hutan lengkap dengan kasur nyaman, kamar mandi, dan
            sarapan. Pilih tanggal, pesan, dan datang saja.</p>
        <a href="<?= url('reservasi.php') ?>" class="btn btn-lg btn-light fw-semibold me-2">Pesan sekarang</a>
        <a href="#kamar" class="btn btn-lg btn-outline-light">Lihat kamar</a>
    </div>
</section>

<section class="container py-5" id="kamar">
    <div class="d-flex justify-content-between align-items-end mb-4">
        <div>
            <h2 class="h3 mb-1">Pilihan kamar</h2>
            <p class="text-secondary mb-0">Harga per unit per malam, sudah termasuk sarapan.</p>
        </div>
    </div>
    <div class="row g-4" id="daftar-kamar">
        <div class="col-12 text-center text-secondary py-5">
            <span class="spinner-border" aria-hidden="true"></span>
            <span class="visually-hidden">Memuat kamar</span>
        </div>
    </div>
</section>

<section class="bg-white py-5">
    <div class="container">
        <h2 class="h3 mb-4 text-center">Cara reservasi</h2>
        <div class="row g-4 text-center">
            <?php foreach ([
                ['Pilih kamar & tanggal', 'Tentukan jenis kamar, tanggal check-in dan check-out, serta jumlah unit.'],
                ['Isi data & asuransi', 'Lengkapi data kontak. Tambahkan asuransi agar bisa refund jika batal.'],
                ['Bayar', 'Selesaikan pembayaran dalam 30 menit dan simpan kode booking Anda.'],
                ['Check-in', 'Saat tiba, masukkan kode booking di halaman Check-in dan tunjukkan kartunya.'],
            ] as $i => [$judul_langkah, $isi]): ?>
                <div class="col-sm-6 col-lg-3">
                    <span class="langkah-nomor mb-3"><?= $i + 1 ?></span>
                    <h3 class="h6"><?= $judul_langkah ?></h3>
                    <p class="text-secondary small mb-0"><?= $isi ?></p>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="alert alert-light border mt-4 mb-0 small">
            <i class="bi bi-shield-check text-success" aria-hidden="true"></i>
            <strong>Asuransi pembatalan (+10%)</strong>: refund 100% jika dibatalkan lebih dari 3 hari sebelum menginap,
            50% jika 3 hari atau kurang. Tanpa asuransi, pembatalan tidak mendapat refund.
        </div>
    </div>
</section>

<section class="container py-5">
    <div class="d-flex justify-content-between align-items-end mb-4">
        <h2 class="h3 mb-0">Artikel &amp; tips</h2>
        <a href="<?= url('artikel.php') ?>">Semua artikel <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
    </div>
    <div class="row g-4" id="daftar-artikel"></div>
</section>

<section class="container pb-5" id="kontak">
    <div class="row g-4 align-items-center">
        <div class="col-lg-5">
            <h2 class="h3">Kontak &amp; lokasi</h2>
            <p class="text-secondary">Sekitar 45 menit dari pusat kota Bandung. Area parkir tersedia.</p>
            <ul class="list-unstyled">
                <li class="mb-2"><i class="bi bi-geo-alt text-primary" aria-hidden="true"></i> Jl. Pinus Raya No. 8,
                    Lembang, Bandung Barat</li>
                <li class="mb-2"><i class="bi bi-whatsapp text-primary" aria-hidden="true"></i> 0812-0000-1234
                    (08.00–20.00)</li>
                <li class="mb-2"><i class="bi bi-envelope text-primary" aria-hidden="true"></i> halo@glampora.test</li>
                <li><i class="bi bi-clock text-primary" aria-hidden="true"></i> Check-in 14.00 · Check-out 12.00</li>
            </ul>
        </div>
        <div class="col-lg-7">
            <div class="ratio ratio-16x9 rounded overflow-hidden border">
                <iframe src="https://www.google.com/maps?q=Lembang,Bandung%20Barat&output=embed"
                    title="Peta lokasi Glampora" loading="lazy"></iframe>
            </div>
        </div>
    </div>
</section>
<?php
$scripts = ['assets/js/beranda.js'];
require __DIR__ . '/includes/footer.php';
?>