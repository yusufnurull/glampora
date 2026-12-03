<?php
/** DAFTAR ARTIKEL — Penanggung jawab: FRONTEND 1 (data dari api/artikel.php) */
require_once __DIR__ . '/includes/bootstrap.php';
$judul = 'Artikel';
$menu = 'artikel';
require __DIR__ . '/includes/header.php';
?>
<section class="container py-5">
  <h1 class="h3 mb-1">Artikel & tips glamping</h1>
  <p class="text-secondary mb-4">Persiapan, checklist, dan inspirasi sebelum menginap.</p>
  <div class="row g-4" id="daftar-artikel">
    <div class="col-12 text-center py-5"><span class="spinner-border" aria-hidden="true"></span><span
        class="visually-hidden">Memuat</span></div>
  </div>
</section>
<?php
$scripts = ['assets/js/beranda.js', 'assets/js/artikel.js'];
require __DIR__ . '/includes/footer.php';