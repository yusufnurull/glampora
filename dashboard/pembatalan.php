<?php
/** PERSETUJUAN PEMBATALAN — Penanggung jawab: FRONTEND 2 (data dari api/cancellations.php) */
require_once __DIR__ . '/../includes/bootstrap.php';
$user  = cek_role(['ADMIN', 'STAFF']);
$judul = 'Pembatalan';
$menu  = 'pembatalan';
require __DIR__ . '/../includes/dashboard_header.php';
?>
<ul class="nav nav-tabs mb-3" role="tablist">
    <li class="nav-item"><button class="nav-link active" data-status="PENDING" type="button">Menunggu <span class="badge text-bg-warning text-dark" id="jumlah-pending">0</span></button></li>
    <li class="nav-item"><button class="nav-link" data-status="SEMUA" type="button">Riwayat</button></li>
</ul>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table tabel-data align-middle">
                <thead><tr><th>Booking</th><th>Tamu</th><th>Menginap</th><th>Asuransi</th><th class="wrap">Alasan</th><th>Refund</th><th>Status</th><th></th></tr></thead>
                <tbody id="tabel-pembatalan"></tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal proses pengajuan -->
<div class="modal fade" id="modal-proses" tabindex="-1" aria-labelledby="judul-proses" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" id="form-proses" novalidate>
            <div class="modal-header">
                <h2 class="modal-title h5" id="judul-proses">Proses pembatalan</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger d-none form-alert" role="alert"></div>
                <input type="hidden" name="aksi">
                <dl class="row mb-3 small" id="ringkasan-proses"></dl>
                <div class="mb-1">
                    <label for="catatan" class="form-label">Catatan administrasi refund/deposit</label>
                    <textarea id="catatan" name="catatan" class="form-control" rows="3"></textarea>
                    <div class="invalid-feedback"></div>
                    <div class="form-text" id="bantuan-catatan"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn" id="tombol-proses">Simpan</button>
            </div>
        </form>
    </div>
</div>
<?php
$scripts = ['assets/js/dashboard/pembatalan.js'];
require __DIR__ . '/../includes/dashboard_footer.php';
