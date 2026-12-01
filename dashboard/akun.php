<?php
/** MANAJEMEN AKUN (KHUSUS ADMIN) — Penanggung jawab: FRONTEND 2 (data dari api/akun.php) */
require_once __DIR__ . '/../includes/bootstrap.php';
$user  = cek_role(['ADMIN']);
$judul = 'Manajemen Akun';
$menu  = 'akun';
require __DIR__ . '/../includes/dashboard_header.php';
?>
<div class="card border-0 shadow-sm">
    <div class="card-body">
        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
            <form id="filter-akun" class="d-flex flex-wrap gap-2">
                <label class="visually-hidden" for="f-q">Cari</label>
                <input id="f-q" name="q" class="form-control" placeholder="Cari nama atau email">
                <label class="visually-hidden" for="f-role">Role</label>
                <select id="f-role" name="role" class="form-select w-auto">
                    <option value="">Semua role</option>
                    <option>ADMIN</option><option>STAFF</option><option>USER</option>
                </select>
                <button class="btn btn-outline-primary"><i class="bi bi-search" aria-hidden="true"></i> Cari</button>
            </form>
            <button class="btn btn-primary" id="tombol-tambah-akun"><i class="bi bi-person-plus" aria-hidden="true"></i> Tambah akun</button>
        </div>
        <div class="table-responsive">
            <table class="table table-hover tabel-data">
                <thead><tr><th>Nama</th><th>Email</th><th>Telepon</th><th>Role</th><th>Status</th><th>Terdaftar</th><th></th></tr></thead>
                <tbody id="tabel-akun"></tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="modal-akun" tabindex="-1" aria-labelledby="judul-modal-akun" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" id="form-akun" novalidate>
            <div class="modal-header">
                <h2 class="modal-title h5" id="judul-modal-akun">Tambah akun</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger d-none form-alert" role="alert"></div>
                <div class="mb-3"><label class="form-label" for="u-nama">Nama</label>
                    <input id="u-nama" name="nama" class="form-control" required><div class="invalid-feedback"></div></div>
                <div class="mb-3"><label class="form-label" for="u-email">Email</label>
                    <input id="u-email" name="email" type="email" class="form-control" required><div class="invalid-feedback"></div></div>
                <div class="mb-3"><label class="form-label" for="u-telepon">Telepon (opsional)</label>
                    <input id="u-telepon" name="telepon" class="form-control" placeholder="081234567890"><div class="invalid-feedback"></div></div>
                <div class="mb-3"><label class="form-label" for="u-role">Role</label>
                    <select id="u-role" name="role" class="form-select"><option>USER</option><option>STAFF</option><option>ADMIN</option></select>
                    <div class="invalid-feedback"></div></div>
                <div class="mb-3"><label class="form-label" for="u-password" id="label-password">Password</label>
                    <input id="u-password" name="password" type="password" class="form-control" autocomplete="new-password"><div class="invalid-feedback"></div>
                    <div class="form-text" id="bantuan-password">Minimal 8 karakter.</div></div>
                <div class="form-check form-switch d-none" id="wadah-aktif">
                    <input class="form-check-input" type="checkbox" role="switch" id="u-aktif">
                    <label class="form-check-label" for="u-aktif">Akun aktif (bisa login)</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary" id="tombol-simpan-akun">Simpan</button>
            </div>
        </form>
    </div>
</div>
<?php
$scripts = ['assets/js/dashboard/akun.js'];
require __DIR__ . '/../includes/dashboard_footer.php';
