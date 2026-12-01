<?php
/** KELOLA ARTIKEL — Penanggung jawab: FRONTEND 2 (data dari api/artikel.php) */
require_once __DIR__ . '/../includes/bootstrap.php';
$user  = cek_role(['ADMIN', 'STAFF']);
$judul = 'Artikel';
$menu  = 'artikel';
require __DIR__ . '/../includes/dashboard_header.php';
?>
<div class="card border-0 shadow-sm">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h5 mb-0">Daftar artikel</h2>
            <button class="btn btn-primary" id="tombol-tambah-artikel"><i class="bi bi-plus-lg" aria-hidden="true"></i> Tulis artikel</button>
        </div>
        <div class="table-responsive">
            <table class="table table-hover tabel-data">
                <thead><tr><th>Cover</th><th class="wrap">Judul</th><th>Penulis</th><th>Tanggal</th><th>Status</th><th></th></tr></thead>
                <tbody id="tabel-artikel"></tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="modal-artikel" tabindex="-1" aria-labelledby="judul-modal-artikel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form class="modal-content" id="form-artikel" enctype="multipart/form-data" novalidate>
            <div class="modal-header">
                <h2 class="modal-title h5" id="judul-modal-artikel">Tulis artikel</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger d-none form-alert" role="alert"></div>
                <div class="mb-3"><label class="form-label" for="a-judul">Judul</label>
                    <input id="a-judul" name="judul" class="form-control" required maxlength="200"><div class="invalid-feedback"></div>
                    <div class="form-text">Alamat artikel: <code id="pratinjau-slug">…</code></div></div>
                <div class="mb-3"><label class="form-label" for="a-ringkasan">Ringkasan</label>
                    <textarea id="a-ringkasan" name="ringkasan" class="form-control" rows="2" maxlength="300" required></textarea><div class="invalid-feedback"></div></div>
                <div class="mb-3"><label class="form-label" for="a-isi">Isi artikel</label>
                    <textarea id="a-isi" name="isi" class="form-control" rows="10" required></textarea><div class="invalid-feedback"></div>
                    <div class="form-text">Pisahkan paragraf dengan baris kosong.</div></div>
                <div class="mb-3"><label class="form-label" for="a-cover">Gambar cover (opsional, maks 2 MB)</label>
                    <input id="a-cover" name="cover" type="file" accept="image/jpeg,image/png,image/webp" class="form-control"><div class="invalid-feedback"></div></div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" role="switch" id="a-terbit" checked>
                    <label class="form-check-label" for="a-terbit">Terbitkan (tampil di halaman artikel)</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary" id="tombol-simpan-artikel">Simpan</button>
            </div>
        </form>
    </div>
</div>
<?php
$scripts = ['assets/js/dashboard/artikel.js'];
require __DIR__ . '/../includes/dashboard_footer.php';
