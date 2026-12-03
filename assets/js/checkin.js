/* CHECK-IN TAMU — Penanggung jawab: FRONTEND 1 (api/checkin.php milik Backend 2) */
const CHECKLIST_DASAR = [
    'Kunci / kartu akses kamar diterima',
    'Handuk dan perlengkapan mandi lengkap',
    'Kasur, bantal, dan selimut bersih',
    'Lampu, stop kontak, dan air berfungsi',
    'Kondisi tenda/kamar tidak ada kerusakan',
    'Penjelasan jam sarapan & aturan api unggun',
];

// Pesan sesuai status_checkin dari API
const PESAN_STATUS = {
    BERHASIL: ['success', 'Check-in berhasil', 'Selamat datang! Selamat menikmati masa menginap.'],
    SUDAH_CHECKIN: ['info', 'Sudah check-in', 'Booking ini sudah check-in sebelumnya. Kartu ditampilkan kembali.'],
    BELUM_WAKTUNYA: ['warning', 'Belum waktunya check-in', 'Booking valid, tetapi tanggal check-in belum tiba. Tunjukkan kartu ini saat Anda tiba.'],
};

function tampilkanKartu(b) {
    const [warna, judulStatus, pesan] = PESAN_STATUS[b.status_checkin];
    const checklist = CHECKLIST_DASAR.concat(b.fasilitas.map(f => 'Fasilitas tersedia: ' + f));

    $('#hasil-checkin').html(`
        <div class="alert alert-${warna} no-print"><strong>${esc(judulStatus)}.</strong> ${esc(pesan)}</div>
        <article class="card kartu-checkin">
            <div class="card-body p-4">
                <div class="d-flex flex-column flex-sm-row gap-4 align-items-sm-center">
                    <div class="qr bg-white p-2 border rounded mx-auto mx-sm-0" id="qr" role="img" aria-label="QR code kode booking ${esc(b.kode)}"></div>
                    <div class="flex-grow-1">
                        <p class="small text-secondary mb-1">Kartu check-in · Glampora</p>
                        <h2 class="h3 mb-1">${esc(b.kode)}</h2>
                        <p class="mb-2">${badgeStatus(b.status)}</p>
                        <dl class="row small mb-0">
                            <dt class="col-4 fw-normal text-secondary">Tamu</dt><dd class="col-8">${esc(b.nama_tamu)}</dd>
                            <dt class="col-4 fw-normal text-secondary">Kamar</dt><dd class="col-8">${esc(b.kamar)} · ${b.jumlah_unit} unit</dd>
                            <dt class="col-4 fw-normal text-secondary">Check-in</dt><dd class="col-8">${esc(b.check_in_teks)} (mulai 14.00)</dd>
                            <dt class="col-4 fw-normal text-secondary">Check-out</dt><dd class="col-8">${esc(b.check_out_teks)} (maks. 12.00)</dd>
                            <dt class="col-4 fw-normal text-secondary">Asuransi</dt><dd class="col-8">${b.dengan_asuransi ? 'Ya' : 'Tidak'}</dd>
                        </dl>
                    </div>
                </div>
                <hr>
                <h3 class="h6">Checklist serah terima kamar</h3>
                <div class="row">
                    ${checklist.map((item, i) => `
                        <div class="col-md-6"><div class="form-check">
                            <input class="form-check-input" type="checkbox" id="cek-${i}">
                            <label class="form-check-label small" for="cek-${i}">${esc(item)}</label>
                        </div></div>`).join('')}
                </div>
                <div class="row mt-4 small text-secondary">
                    <div class="col-6">Tanda tangan tamu<div class="border-bottom mt-5"></div></div>
                    <div class="col-6">Petugas<div class="border-bottom mt-5"></div></div>
                </div>
            </div>
        </article>
        <button class="btn btn-outline-primary mt-3 no-print" onclick="window.print()"><i class="bi bi-printer" aria-hidden="true"></i> Cetak kartu</button>`);

    new QRCode(document.getElementById('qr'), { text: b.qr_teks, width: 144, height: 144 });
}

$(function () {
    $('#form-checkin').on('submit', function (e) {
        e.preventDefault();
        const $form = $(this);
        const $btn = $form.find('[type=submit]');
        bersihkanErrorForm($form);
        $('#hasil-checkin').empty();
        setLoading($btn, true);

        api('POST', 'checkin.php', Object.fromEntries(new FormData(this)))
            .then(function (b) { tampilkanKartu(b); $form[0].reset(); })
            .catch(err => tampilkanErrorForm($form, err))
            .finally(() => setLoading($btn, false));
    });
});