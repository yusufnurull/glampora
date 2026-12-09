/* PEMBAYARAN SIMULASI — Penanggung jawab: FRONTEND 1 */
const $wadah = $('#wadah-pembayaran');
const kode = $wadah.data('kode');
let timer = null;

function rincian(b) {
    return `
        <dl class="row small mb-0">
            <dt class="col-5 fw-normal text-secondary">Kode booking</dt><dd class="col-7 fw-bold">${esc(b.kode)}</dd>
            <dt class="col-5 fw-normal text-secondary">Kamar</dt><dd class="col-7">${esc(b.kamar)} · ${b.jumlah_unit} unit</dd>
            <dt class="col-5 fw-normal text-secondary">Menginap</dt><dd class="col-7">${esc(b.check_in_teks)} – ${esc(b.check_out_teks)} (${b.malam} malam)</dd>
            <dt class="col-5 fw-normal text-secondary">Pemesan</dt><dd class="col-7">${esc(b.nama_tamu)}<br>${esc(b.email_tamu)}</dd>
            <dt class="col-5 fw-normal text-secondary">Harga kamar</dt><dd class="col-7">${rupiah(b.subtotal)}</dd>
            <dt class="col-5 fw-normal text-secondary">Asuransi</dt><dd class="col-7">${b.dengan_asuransi ? rupiah(b.biaya_asuransi) : 'Tidak'}</dd>
            <dt class="col-5">Total</dt><dd class="col-7 fs-5 fw-bold">${rupiah(b.total)}</dd>
        </dl>`;
}

function tampilkanSukses(b) {
    $wadah.html(`
        <div class="text-center mb-4">
            <i class="bi bi-check-circle-fill text-success display-3" aria-hidden="true"></i>
            <h1 class="h3 mt-2">Pembayaran berhasil</h1>
            <p class="text-secondary">Simpan kode booking berikut untuk check-in.</p>
            <div class="d-inline-flex align-items-center gap-2 border rounded px-3 py-2 bg-white">
                <span class="fs-3 fw-bold" id="kode-booking">${esc(b.kode)}</span>
                <button class="btn btn-sm btn-outline-secondary" id="salin-kode"><i class="bi bi-clipboard" aria-hidden="true"></i> Salin</button>
            </div>
        </div>
        <div class="card border-0 shadow-sm mb-3"><div class="card-body">${rincian(b)}</div></div>
        <div class="alert alert-light border small">
            Saat tiba, buka halaman <a href="${BASE_URL}/checkin.php">Check-in</a> lalu masukkan kode booking dan email/nomor HP pemesan.
        </div>
        <div class="d-flex gap-2">
            <a href="${BASE_URL}/checkin.php" class="btn btn-primary">Ke halaman check-in</a>
            <a href="${BASE_URL}/profil.php" class="btn btn-outline-secondary">Lihat riwayat</a>
        </div>`);

    $('#salin-kode').on('click', function () {
        navigator.clipboard.writeText(b.kode).then(() => toast('Kode booking disalin.'));
    });
}

const BATAS_MENIT = 30;   // sama dengan BATAS_BAYAR_MENIT di includes/booking.php

/** Sisa detik sampai batas bayar. Waktu server = WIB, jadi ditandai +07:00 agar benar di zona waktu mana pun. */
function sisaDetik(batas) {
    return Math.max(0, Math.floor((new Date(batas.replace(' ', 'T') + '+07:00') - new Date()) / 1000));
}

function hitungMundur(batas) {
    const sisa = sisaDetik(batas);
    const mm = String(Math.floor(sisa / 60)).padStart(2, '0');
    const ss = String(sisa % 60).padStart(2, '0');
    const persen = Math.min(100, sisa / (BATAS_MENIT * 60) * 100);

    $('#hitung-mundur').text(mm + ':' + ss);
    $('#bar-waktu').parent().attr('aria-valuenow', Math.round(persen));
    $('#bar-waktu').css('width', persen + '%')
        .toggleClass('bg-success', sisa > 300)
        .toggleClass('bg-warning', sisa <= 300 && sisa > 60)
        .toggleClass('bg-danger', sisa <= 60);
    $('#kartu-waktu').toggleClass('mendesak', sisa > 0 && sisa <= 60);

    if (sisa === 0) {
        clearInterval(timer);
        $('#tombol-bayar').prop('disabled', true);
        $('#kartu-waktu').removeClass('mendesak');
        $('#info-batas').html('<span class="text-danger fw-semibold">Waktu pembayaran habis. Silakan buat reservasi baru.</span>');
    }
}

function tampilkanTagihan(b) {
    $wadah.html(`
        <h1 class="h3 mb-3">Selesaikan pembayaran</h1>
        <div class="card border-0 shadow-sm mb-3 kartu-waktu" id="kartu-waktu">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span id="info-batas" class="text-secondary"><i class="bi bi-hourglass-split" aria-hidden="true"></i> Sisa waktu bayar</span>
                    <span class="hitung-mundur fs-3 fw-bold" id="hitung-mundur" role="timer" aria-live="off">--:--</span>
                </div>
                <div class="progress" role="progressbar" aria-label="Sisa waktu bayar" aria-valuemin="0" aria-valuemax="100">
                    <div class="progress-bar bg-success" id="bar-waktu" style="width: 100%"></div>
                </div>
                <div class="small text-secondary mt-2">Batas bayar pukul ${esc(b.batas_bayar.slice(11, 16))} WIB. Lewat dari itu, booking otomatis batal.</div>
            </div>
        </div>
        <div class="card border-0 shadow-sm mb-3"><div class="card-body">${rincian(b)}</div></div>
        <div class="card border-0 shadow-sm"><div class="card-body">
            <h2 class="h6">Metode pembayaran</h2>
            <div class="form-check mb-3">
                <input class="form-check-input" type="radio" id="metode-simulasi" checked>
                <label class="form-check-label" for="metode-simulasi">Pembayaran simulasi (sandbox, tidak ada uang sungguhan)</label>
            </div>
            <button class="btn btn-primary btn-lg w-100" id="tombol-bayar">Bayar ${rupiah(b.total)}</button>
        </div></div>`);

    hitungMundur(b.batas_bayar);
    timer = setInterval(() => hitungMundur(b.batas_bayar), 1000);

    $('#tombol-bayar').on('click', function () {
        const $btn = $(this);
        setLoading($btn, true);
        api('POST', 'payments.php', { kode: b.kode })
            .then(function () {
                clearInterval(timer);
                tampilkanSukses(Object.assign(b, { status: 'CONFIRMED' }));
            })
            .catch(function (err) {
                toast(err.message, 'danger');
                setLoading($btn, false);
                if (err.status === 410 || err.status === 409) {
                    clearInterval(timer);
                    $btn.prop('disabled', true);
                    $('#info-batas').html(`<span class="text-danger">${esc(err.message)}</span>`);
                }
            });
    });
}

$(function () {
    if (!kode) {
        $wadah.html(`<div class="alert alert-warning">Kode booking tidak ada. <a href="${BASE_URL}/reservasi.php">Buat reservasi</a>.</div>`);
        return;
    }

    api('GET', 'bookings.php', { kode: kode }).then(function (b) {
        if (b.status === 'PENDING_PAYMENT') tampilkanTagihan(b);
        else if (b.status === 'CANCELLED') $wadah.html(`<div class="alert alert-danger">Booking ${esc(b.kode)} sudah dibatalkan atau melewati batas waktu bayar. <a href="${BASE_URL}/reservasi.php">Buat reservasi baru</a>.</div>`);
        else tampilkanSukses(b);
    }).catch(err => $wadah.html(`<div class="alert alert-danger">${esc(err.message)}</div>`));
});