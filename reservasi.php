<?php
/** FORM RESERVASI — Penanggung jawab: FRONTEND 1 (Cek stok & harga: api/availability.php, Simpan booking: api/bookings.php milik Backend 2) */
require_once __DIR__ . '/includes/bootstrap.php';

$user = user_login();
$judul = 'Reservasi';
$menu = 'reservasi';
require __DIR__ . '/includes/header.php';
?>
<section class="container py-5">
    <h1 class="h3 mb-1">Reservasi kamar</h1>
    <p class="text-secondary mb-4">
        Pilih kamar dan tanggal, sisa unit akan dicek otomatis.
        <?php if (!$user): ?>
            Punya akun? <a href="<?= url('login.php?next=' . urlencode(url('reservasi.php'))) ?>">Masuk</a> agar reservasi
            tersimpan di profil.
        <?php endif; ?>
    </p>

    <form id="form-reservasi" class="row g-4" novalidate>
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body">
                    <h2 class="h5 mb-3">1. Kamar &amp; tanggal</h2>
                    <div class="alert alert-danger d-none form-alert" role="alert"></div>
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="room_type_id" class="form-label">Jenis kamar</label>
                            <select id="room_type_id" name="room_type_id" class="form-select" required
                                data-awal="<?= (int) ($_GET['kamar'] ?? 0) ?>">
                                <option value="">Memuat...</option>
                            </select>
                            <div class="invalid-feedback"></div>
                            <div class="form-text" id="info-kamar"></div>
                        </div>

                        <div class="col-sm-5">
                            <label for="check_in" class="form-label">Check-in</label>
                            <input type="date" id="check_in" name="check_in" class="form-control" required
                                min="<?= date('Y-m-d') ?>">
                            <div class="invalid-feedback"></div>
                        </div>

                        <div class="col-sm-5">
                            <label for="check_out" class="form-label">Check-out</label>
                            <input type="date" id="check_out" name="check_out" class="form-control" required
                                min="<?= date('Y-m-d', strtotime('+1 day')) ?>">
                            <div class="invalid-feedback"></div>
                        </div>

                        <div class="col-sm-2">
                            <label for="jumlah_unit" class="form-label">Unit</label>
                            <input type="number" id="jumlah_unit" name="jumlah_unit" class="form-control" value="1"
                                min="1" max="20" required>
                            <div class="invalid-feedback"></div>
                        </div>

                        <div class="col-12">
                            <!-- Kalender ketersediaan: diisi assets/js/reservasi.js dari api/availability.php?bulan= -->
                            <div class="kalender-stok border rounded-3 p-3" id="kalender">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <button type="button" class="btn btn-sm btn-outline-secondary" id="kal-sebelum"
                                        aria-label="Bulan sebelumnya"><i class="bi bi-chevron-left"
                                            aria-hidden="true"></i></button>
                                    <strong id="kal-judul" aria-live="polite">Kalender ketersediaan</strong>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" id="kal-sesudah"
                                        aria-label="Bulan berikutnya"><i class="bi bi-chevron-right"
                                            aria-hidden="true"></i></button>
                                </div>
                                <div class="kal-grid" id="kal-grid"></div>
                                <div class="d-flex flex-wrap gap-3 small text-secondary mt-3 kal-legenda">
                                    <span><span class="kal-contoh tersedia"></span> Tersedia</span>
                                    <span><span class="kal-contoh sedikit"></span> Tinggal sedikit</span>
                                    <span><span class="kal-contoh penuh"></span> Penuh</span>
                                    <span><span class="kal-contoh terpilih"></span> Tanggal menginap</span>
                                </div>
                                <div class="small mt-2" id="kal-petunjuk" aria-live="polite">Pilih jenis kamar untuk
                                    melihat ketersediaan.</div>
                            </div>
                        </div>

                        <div class="col-12">
                            <input type="hidden" name="tanggal">
                            <div class="invalid-feedback d-block" id="error-tanggal"></div>
                            <div id="status-stok" class="small" aria-live="polite"></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body">
                    <h2 class="h5 mb-3">2. Data pemesan</h2>
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="nama_tamu" class="form-label">Nama lengkap</label>
                            <input id="nama_tamu" name="nama_tamu" class="form-control" required
                                value="<?= e($user['nama'] ?? '') ?>" autocomplete="name">
                            <div class="invalid-feedback"></div>
                        </div>

                        <div class="col-sm-6">
                            <label for="email_tamu" class="form-label">Email</label>
                            <input type="email" id="email_tamu" name="email_tamu" class="form-control" required
                                value="<?= e($user['email'] ?? '') ?>" autocomplete="email">
                            <div class="invalid-feedback"></div>
                        </div>

                        <div class="col-sm-6">
                            <label for="telepon_tamu" class="form-label">Nomor HP</label>
                            <input type="tel" id="telepon_tamu" name="telepon_tamu" class="form-control" required
                                placeholder="081234567890" value="<?= e($user['telepon'] ?? '') ?>" autocomplete="tel">
                            <div class="invalid-feedback"></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h2 class="h5 mb-3">3. Asuransi pembatalan</h2>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="dengan_asuransi" name="dengan_asuransi"
                            value="1">
                        <label class="form-check-label" for="dengan_asuransi">Tambahkan asuransi (+10% dari harga
                            kamar)</label>
                    </div>
                    <ul class="small text-secondary mt-2 mb-0">
                        <li>Batal <strong>lebih dari 3 hari</strong> sebelum check-in: refund <strong>100%</strong>
                            harga kamar.</li>
                        <li>Batal <strong>3 hari atau kurang</strong> sebelum check-in: refund <strong>50%</strong>.
                        </li>
                        <li>Tanpa asuransi: pembatalan tidak mendapat refund. Biaya asuransi tidak dikembalikan.</li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm ringkasan-harga">
                <div class="card-body">
                    <h2 class="h5">Ringkasan</h2>
                    <dl class="row small mb-0" id="ringkasan">
                        <dt class="col-6 fw-normal text-secondary">Kamar</dt>
                        <dd class="col-6 text-end" id="r-kamar">-</dd>
                        <dt class="col-6 fw-normal text-secondary">Lama menginap</dt>
                        <dd class="col-6 text-end" id="r-malam">-</dd>
                        <dt class="col-6 fw-normal text-secondary">Harga kamar</dt>
                        <dd class="col-6 text-end" id="r-subtotal">-</dd>
                        <dt class="col-6 fw-normal text-secondary">Asuransi</dt>
                        <dd class="col-6 text-end" id="r-asuransi">-</dd>
                    </dl>
                    <hr>
                    <div class="d-flex justify-content-between fs-5 fw-bold mb-3">
                        <span>Total</span>
                        <span id="r-total">-</span>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 btn-lg" id="tombol-pesan" disabled>Pesan &amp;
                        lanjut bayar</button>
                    <p class="small text-secondary mt-2 mb-0">Pembayaran harus diselesaikan dalam 30 menit.</p>
                </div>
            </div>
        </div>
    </form>
</section>
<?php
$scripts = ['assets/js/reservasi.js'];
require __DIR__ . '/includes/footer.php';
?>