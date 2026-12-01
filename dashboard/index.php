<?php
/** DASHBOARD RINGKASAN — Penanggung jawab: FRONTEND 2 (data dari api/statistik.php & api/bookings.php) */
require_once __DIR__ . '/../includes/bootstrap.php';
$user  = cek_role(['ADMIN', 'STAFF']);
$judul = 'Ringkasan';
$menu  = 'ringkasan';
require __DIR__ . '/../includes/dashboard_header.php';
?>
<div class="row g-3 mb-4">
    <?php foreach ([
        ['booking_hari_ini', 'Check-in hari ini', 'calendar-check', 'success'],
        ['tamu_menginap', 'Unit sedang terisi', 'house-heart', 'primary'],
        ['pembatalan_menunggu', 'Pembatalan menunggu', 'hourglass-split', 'warning'],
        ['pendapatan_bulan_ini', 'Pendapatan bulan ini', 'cash-coin', 'info'],
    ] as [$kunci, $label, $ikon, $warna]): ?>
        <div class="col-6 col-xl-3">
            <div class="card kartu-statistik h-100 border-0 shadow-sm">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="ikon bg-<?= $warna ?>-subtle text-<?= $warna ?>-emphasis"><i class="bi bi-<?= $ikon ?>" aria-hidden="true"></i></div>
                    <div>
                        <div class="small text-secondary"><?= $label ?></div>
                        <div class="fs-4 fw-semibold" id="stat-<?= $kunci ?>">–</div>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-3 mb-4">
    <div class="col-xl-8">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <h2 class="h5 mb-0">Penyewaan &amp; pembatalan</h2>
                    <label class="d-flex align-items-center gap-2 small">Periode
                        <select id="periode" class="form-select form-select-sm w-auto">
                            <option value="harian">14 hari terakhir</option>
                            <option value="mingguan">8 minggu terakhir</option>
                            <option value="bulanan" selected>6 bulan terakhir</option>
                        </select>
                    </label>
                </div>
                <div style="height: 300px"><canvas id="grafik-sewa" aria-label="Grafik penyewaan dan pembatalan per periode" role="img"></canvas></div>
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h2 class="h5">Tingkat okupansi</h2>
                <p class="small text-secondary">Pemakaian stok 30 hari terakhir per jenis kamar</p>
                <div style="height: 260px"><canvas id="grafik-okupansi" aria-label="Grafik tingkat okupansi per jenis kamar" role="img"></canvas></div>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <h2 class="h5 mb-3">Transaksi</h2>
        <form id="filter-transaksi" class="row g-2 mb-3">
            <div class="col-md-4"><label class="visually-hidden" for="q">Cari</label>
                <input id="q" name="q" class="form-control" placeholder="Cari kode, nama, atau email"></div>
            <div class="col-6 col-md-2"><label class="visually-hidden" for="status">Status</label>
                <select id="status" name="status" class="form-select">
                    <option value="">Semua status</option>
                    <option value="PENDING_PAYMENT">Menunggu Pembayaran</option>
                    <option value="CONFIRMED">Terkonfirmasi</option>
                    <option value="CHECKED_IN">Sudah Check-in</option>
                    <option value="COMPLETED">Selesai</option>
                    <option value="CANCELLED">Dibatalkan</option>
                </select></div>
            <div class="col-6 col-md-2"><label class="visually-hidden" for="dari">Check-in dari</label>
                <input id="dari" name="dari" type="date" class="form-control" title="Check-in dari"></div>
            <div class="col-6 col-md-2"><label class="visually-hidden" for="sampai">Check-in sampai</label>
                <input id="sampai" name="sampai" type="date" class="form-control" title="Check-in sampai"></div>
            <div class="col-6 col-md-2 d-grid"><button class="btn btn-primary"><i class="bi bi-search" aria-hidden="true"></i> Terapkan</button></div>
        </form>
        <div class="table-responsive">
            <table class="table table-hover tabel-data">
                <thead><tr><th>Kode</th><th>Tamu</th><th>Kamar</th><th>Menginap</th><th>Unit</th><th>Asuransi</th><th class="text-end">Total</th><th>Status</th></tr></thead>
                <tbody id="tabel-transaksi"></tbody>
            </table>
        </div>
        <div class="d-flex justify-content-between align-items-center">
            <small class="text-secondary" id="info-transaksi"></small>
            <div id="paginasi-transaksi"></div>
        </div>
    </div>
</div>
<?php
$scripts_cdn = ['https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.js'];
$scripts = ['assets/js/dashboard/ringkasan.js'];
require __DIR__ . '/../includes/dashboard_footer.php';
