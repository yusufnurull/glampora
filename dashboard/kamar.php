<?php
/** KELOLA JENIS KAMAR & KATEGORI — Penanggung jawab: FRONTEND 2 (data dari api/kamar.php & api/kategori.php) */
require_once __DIR__ . '/../includes/bootstrap.php';
$user  = cek_role(['ADMIN', 'STAFF']);
$judul = 'Jenis Kamar';
$menu  = 'kamar';
require __DIR__ . '/../includes/dashboard_header.php';
?>
<div class="row g-3">
    <div class="col-xl-9">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h5 mb-0">Daftar jenis kamar</h2>
                    <button class="btn btn-primary" id="tombol-tambah-kamar"><i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah kamar</button>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover tabel-data">
                        <thead><tr><th>Foto</th><th>Nama</th><th>Kategori</th><th>Kapasitas</th><th>Stok total</th><th class="text-end">Tarif/malam</th><th>Status</th><th></th></tr></thead>
                        <tbody id="tabel-kamar"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h2 class="h5">Kategori</h2>
                <form id="form-kategori" class="input-group mb-3" novalidate>
                    <label class="visually-hidden" for="nama-kategori">Nama kategori baru</label>
                    <input id="nama-kategori" name="nama" class="form-control" placeholder="Kategori baru" required>
                    <button class="btn btn-outline-primary">Tambah</button>
                </form>
                <ul class="list-group list-group-flush" id="daftar-kategori"></ul>
            </div>
        </div>
    </div>
</div>

<!-- Modal tambah/ubah kamar -->
<div class="modal fade" id="modal-kamar" tabindex="-1" aria-labelledby="judul-modal-kamar" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form class="modal-content" id="form-kamar" enctype="multipart/form-data" novalidate>
            <div class="modal-header">
                <h2 class="modal-title h5" id="judul-modal-kamar">Tambah kamar</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger d-none form-alert" role="alert"></div>
                <div class="row g-3">
                    <div class="col-md-8"><label class="form-label" for="k-nama">Nama</label>
                        <input id="k-nama" name="nama" class="form-control" required maxlength="100"><div class="invalid-feedback"></div></div>
                    <div class="col-md-4"><label class="form-label" for="k-kategori">Kategori</label>
                        <select id="k-kategori" name="category_id" class="form-select" required></select><div class="invalid-feedback"></div></div>
                    <div class="col-12"><label class="form-label" for="k-deskripsi">Deskripsi</label>
                        <textarea id="k-deskripsi" name="deskripsi" class="form-control" rows="3" required></textarea><div class="invalid-feedback"></div></div>
                    <div class="col-4"><label class="form-label" for="k-kapasitas">Kapasitas (tamu)</label>
                        <input id="k-kapasitas" name="kapasitas" type="number" min="1" max="20" class="form-control" required><div class="invalid-feedback"></div></div>
                    <div class="col-4"><label class="form-label" for="k-stok">Stok total (unit)</label>
                        <input id="k-stok" name="total_stok" type="number" min="0" class="form-control" required><div class="invalid-feedback"></div></div>
                    <div class="col-4"><label class="form-label" for="k-tarif">Tarif per malam (Rp)</label>
                        <input id="k-tarif" name="tarif_per_malam" type="number" min="1000" step="1000" class="form-control" required><div class="invalid-feedback"></div></div>
                    <div class="col-12"><label class="form-label" for="k-fasilitas">Fasilitas</label>
                        <input id="k-fasilitas" name="fasilitas" class="form-control" placeholder="Pisahkan dengan koma, mis. AC, Sarapan, Kamar mandi dalam"><div class="invalid-feedback"></div></div>
                    <div class="col-md-8"><label class="form-label" for="k-foto">Foto (JPG/PNG/WEBP, maks 2 MB)</label>
                        <input id="k-foto" name="foto" type="file" accept="image/jpeg,image/png,image/webp" class="form-control"><div class="invalid-feedback"></div>
                        <div class="form-check mt-2 d-none" id="wadah-hapus-foto">
                            <input class="form-check-input" type="checkbox" name="hapus_foto" value="1" id="k-hapus-foto">
                            <label class="form-check-label" for="k-hapus-foto">Hapus foto saat ini</label>
                        </div></div>
                    <div class="col-md-4"><img id="pratinjau-foto" src="<?= url('assets/img/placeholder.svg') ?>" alt="Pratinjau foto kamar" class="img-fluid rounded border"></div>
                    <div class="col-12"><div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="k-aktif" name="is_active" value="1" checked>
                        <label class="form-check-label" for="k-aktif">Aktif (tampil dan bisa dipesan)</label></div></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary" id="tombol-simpan-kamar">Simpan</button>
            </div>
        </form>
    </div>
</div>
<?php
$scripts = ['assets/js/dashboard/kamar.js'];
require __DIR__ . '/../includes/dashboard_footer.php';
