/** RIWAYAT RESERVASI, PEMBATALAN & DATA PRIBADI — Penanggung jawab: FRONTEND 1
 *  API: GET bookings.php?mine=1 & POST cancellations.php (Backend 2), PUT/POST profil.php (Backend 1)
 */
let riwayat = [];
let bookingDibatalkan = null;
const modalBatal = new bootstrap.Modal('#modal-batal');

/** Info pengajuan pembatalan (status, refund, catatan staff). */
function infoPembatalan(p) {
    if (!p) return '';
    let isi = `<strong>Pembatalan:</strong> ${badgeStatus(p.status)} <span class="text-secondary">· diajukan ${esc(p.diajukan)}</span>`;
    if (p.status === 'APPROVED') isi += `<br>Refund ${p.persen_refund}% · <strong>${rupiah(p.jumlah_refund)}</strong>`;
    if (p.catatan_admin) isi += `<br><span class="text-secondary">Catatan staff:</span> ${esc(p.catatan_admin)}`;
    return `<div class="small border-top pt-2 mt-2">${isi}</div>`;
}

function kartuRiwayat(b) {
    let aksi = '';
    if (b.status === 'PENDING_PAYMENT') {
        aksi = `<a href="${BASE_URL}/pembayaran.php?kode=${encodeURIComponent(b.kode)}" class="btn btn-primary btn-sm">Bayar sekarang</a>`;
    } else if (b.bisa_dibatalkan) {
        aksi = `<button type="button" class="btn btn-outline-danger btn-sm btn-batal" data-id="${b.id}">Batalkan</button>`;
    }
    return `
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                    <div>
                        <div class="fw-semibold">${esc(b.kode)} — ${esc(b.kamar)}</div>
                        <div class="small text-secondary">${esc(b.check_in_teks)} s.d. ${esc(b.check_out_teks)} · ${b.malam} malam · ${b.jumlah_unit} unit
                            ${b.dengan_asuransi ? ' · <i class="bi bi-shield-check text-success" aria-hidden="true"></i> Asuransi' : ''}</div>
                    </div>
                    ${badgeStatus(b.status)}
                </div>
                ${infoPembatalan(b.pembatalan)}
                <div class="d-flex justify-content-between align-items-center pt-2 mt-2 border-top">
                    <div class="fw-semibold">${rupiah(b.total)}</div>
                    <div>${aksi}</div>
                </div>
            </div>
        </div>`;
}

function muatRiwayat() {
    api('GET', 'bookings.php', { mine: 1 }).then(function (daftar) {
        riwayat = daftar;
        $('#daftar-riwayat').html(daftar.length ? daftar.map(kartuRiwayat).join('') : `
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center py-5">
                    <p class="text-secondary mb-3">Belum ada riwayat reservasi.</p>
                    <a href="${BASE_URL}/reservasi.php" class="btn btn-primary btn-sm">Buat Reservasi</a>
                </div>
            </div>`);
    }).catch(err => $('#daftar-riwayat').html(`<div class="alert alert-danger" role="alert">${esc(err.message)}</div>`));
}

$(function () {
    muatRiwayat();

    // ---------- Pembatalan ----------
    $('#daftar-riwayat').on('click', '.btn-batal', function () {
        bookingDibatalkan = riwayat.find(b => b.id === Number($(this).data('id')));
        const r = bookingDibatalkan.perkiraan_refund;
        const $form = $('#form-batal');
        $form[0].reset();
        bersihkanErrorForm($form);
        $('#judul-batal').text('Batalkan ' + bookingDibatalkan.kode);
        $('#isi-modal-batal').html(`
            <strong>${esc(bookingDibatalkan.kamar)}</strong>, ${esc(bookingDibatalkan.check_in_teks)} s.d. ${esc(bookingDibatalkan.check_out_teks)}<br>
            Perkiraan refund jika disetujui: <strong>${r.persen}% · ${rupiah(r.jumlah)}</strong><br>
            <span class="text-secondary">${esc(r.keterangan)}</span>`);
        modalBatal.show();
    });

    $('#form-batal').on('submit', function (e) {
        e.preventDefault();
        const $form = $(this);
        const $btn = $('#konfirmasi-batal');
        bersihkanErrorForm($form);
        setLoading($btn, true);
        api('POST', 'cancellations.php', { booking_id: bookingDibatalkan.id, alasan: $('#alasan').val() })
            .then(() => { modalBatal.hide(); toast('Pengajuan pembatalan terkirim. Menunggu persetujuan staff.'); muatRiwayat(); })
            .catch(err => tampilkanErrorForm($form, err))
            .finally(() => setLoading($btn, false));
    });

    // ---------- Edit data pribadi ----------
    $('#form-profil').on('submit', function (e) {
        e.preventDefault();
        const $form = $(this);
        const $btn = $form.find('[type=submit]');
        bersihkanErrorForm($form);
        setLoading($btn, true);
        api('PUT', 'profil.php', { nama: $('#p-nama').val(), telepon: $('#p-telepon').val() })
            .then(() => toast('Data diri disimpan.'))
            .catch(err => tampilkanErrorForm($form, err))
            .finally(() => setLoading($btn, false));
    });

    // ---------- Ganti password ----------
    $('#form-password').on('submit', function (e) {
        e.preventDefault();
        const $form = $(this);
        const $btn = $form.find('[type=submit]');
        bersihkanErrorForm($form);
        setLoading($btn, true);
        api('POST', 'profil.php?aksi=password', Object.fromEntries(new FormData(this)))
            .then(() => { $form[0].reset(); toast('Password berhasil diganti.'); })
            .catch(err => tampilkanErrorForm($form, err))
            .finally(() => setLoading($btn, false));
    });
});