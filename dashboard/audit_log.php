<?php
/** CATATAN TINDAKAN STAFF (KHUSUS ADMIN) — Penanggung jawab: FRONTEND 2 (data dari api/audit.php) */
require_once __DIR__ . '/../includes/bootstrap.php';
$user  = cek_role(['ADMIN']);
$judul = 'Catatan Tindakan';
$menu  = 'audit';
require __DIR__ . '/../includes/dashboard_header.php';
?>
<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form id="filter-audit" class="row g-2 mb-3">
            <div class="col-md-4"><label class="form-label small" for="f-staff">Staff/Admin</label>
                <select id="f-staff" name="user_id" class="form-select"><option value="">Semua</option></select></div>
            <div class="col-6 col-md-3"><label class="form-label small" for="f-dari">Dari tanggal</label>
                <input id="f-dari" name="dari" type="date" class="form-control"></div>
            <div class="col-6 col-md-3"><label class="form-label small" for="f-sampai">Sampai tanggal</label>
                <input id="f-sampai" name="sampai" type="date" class="form-control"></div>
            <div class="col-md-2 d-grid align-items-end"><button class="btn btn-primary mt-md-4">Terapkan</button></div>
        </form>
        <div class="table-responsive">
            <table class="table tabel-data">
                <thead><tr><th>Waktu</th><th>Pelaku</th><th>Aksi</th><th>Data</th><th class="wrap">Detail</th></tr></thead>
                <tbody id="tabel-audit"></tbody>
            </table>
        </div>
        <div class="d-flex justify-content-between align-items-center">
            <small class="text-secondary" id="info-audit"></small>
            <div id="paginasi-audit"></div>
        </div>
    </div>
</div>
<?php
$scripts = ['assets/js/dashboard/audit.js'];
require __DIR__ . '/../includes/dashboard_footer.php';
