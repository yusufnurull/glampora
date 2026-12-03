<?php
/**
 * DETAIL ARTIKEL — Penanggung jawab: FRONTEND 1
 * Dirender langsung di server (bukan AJAX) agar judul halaman sesuai artikel dan mudah dibagikan.
 */
require_once __DIR__ . '/includes/bootstrap.php';

$artikel = db_satu(
  $conn,
  'SELECT a.*, u.nama AS penulis FROM articles a LEFT JOIN users u ON u.id = a.author_id
     WHERE a.slug = ? AND (a.is_published = 1 OR ?)',
  'si',
  [$_GET['slug'] ?? '', (int) is_staff(user_login())]
);

if (!$artikel)
  http_response_code(404);
$judul = $artikel['judul'] ?? 'Artikel tidak ditemukan';
$menu = 'artikel';
require __DIR__ . '/includes/header.php';
?>
<article class="container py-5" style="max-width: 760px">
  <?php if (!$artikel): ?>
    <h1 class="h3">Artikel tidak ditemukan</h1>
    <p><a href="<?= url('artikel.php') ?>">Kembali ke daftar artikel</a></p>
  <?php else: ?>
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb small">
        <li class="breadcrumb-item"><a href="<?= url('artikel.php') ?>">Artikel</a></li>
        <li class="breadcrumb-item active" aria-current="page">
          <?= e($artikel['judul']) ?>
        </li>
      </ol>
    </nav>
    <h1 class="display-6 fw-semibold">
      <?= e($artikel['judul']) ?>
    </h1>
    <p class="text-secondary">
      <?= tanggal_id($artikel['created_at']) ?> ·
      <?= e($artikel['penulis'] ?? 'Tim Glampora') ?>
    </p>
    <img src="<?= e(url_upload($artikel['cover'], 'assets/img/artikel.svg')) ?>" alt=""
      class="img-fluid rounded mb-4 w-100" style="max-height: 380px; object-fit: cover">
    <p class="lead">
      <?= e($artikel['ringkasan']) ?>
    </p>
    <div class="isi-artikel">
      <?= e($artikel['isi']) ?>
    </div>
    <hr class="my-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
      <a href="<?= url('artikel.php') ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Artikel lainnya</a>
      <a href="<?= url('reservasi.php') ?>" class="btn btn-primary">Pesan kamar sekarang</a>
    </div>
  <?php endif; ?>
</article>
<?php require __DIR__ . '/includes/footer.php';