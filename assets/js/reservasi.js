/* FORM RESERVASI — Penanggung jawab: FRONTEND 1 */
let daftarKamar = [];
let stokCukup = false;
let permintaanCek = 0; // agar hasil cek lama tidak menimpa hasil terbaru

/** Tambah hari ke string tanggal YYYY-MM-DD. */
function tambahHari(tanggal, hari) {
    const d = new Date(tanggal + 'T00:00:00Z'); // pakai UTC agar tidak bergeser karena zona waktu
    d.setUTCDate(d.getUTCDate() + hari);
    return d.toISOString().slice(0, 10);
}

function resetRingkasan(pesan) {
    stokCukup = false;
    $('#tombol-pesan').prop('disabled', true);
    $('#r-malam, #r-subtotal, #r-asuransi, #r-total').text('-');
    $('#status-stok').html(pesan ? `<span class="text-secondary">${esc(pesan)}</span>` : '');
}

/** Dipanggil setiap kali kamar / tanggal / unit / asuransi berubah. */
function cekKetersediaan() {
    const kamarId = $('#room_type_id').val();
    const ci = $('#check_in').val();
    const co = $('#check_out').val();
    const unit = $('#jumlah_unit').val();

    const kamar = daftarKamar.find(k => k.id === Number(kamarId));
    $('#r-kamar').text(kamar ? kamar.nama : '-');
    $('#info-kamar').text(kamar ? `Maks. ${kamar.kapasitas} tamu per unit · ${rupiah(kamar.tarif_per_malam)}/malam` : '');
    $('#error-tanggal').text('');

    if (!kamarId || !ci || !co) {
        return resetRingkasan('Lengkapi kamar dan tanggal untuk melihat sisa unit.');
    }

    const nomor = ++permintaanCek;
    $('#status-stok').html('<span class="spinner-border spinner-border-sm" aria-hidden="true"></span> Mengecek ketersediaan...');

    api('GET', 'availability.php', {
        room_type_id: kamarId,
        check_in: ci,
        check_out: co,
        unit: unit,
        asuransi: $('#dengan_asuransi').is(':checked') ? 1 : 0,
    }).then(function (d) {
        if (nomor !== permintaanCek) return;
        stokCukup = d.cukup;
        $('#r-malam').text(`${d.malam} malam x ${d.unit} unit`);
        $('#r-subtotal').text(rupiah(d.subtotal));
        $('#r-asuransi').text(d.biaya_asuransi ? rupiah(d.biaya_asuransi) : '-');
        $('#r-total').text(rupiah(d.total));
        $('#status-stok').html(d.cukup
            ? `<span class="text-success"><i class="bi bi-check-circle" aria-hidden="true"></i> Tersedia ${d.tersedia} unit pada tanggal ini.</span>`
            : `<span class="text-danger"><i class="bi bi-x-circle" aria-hidden="true"></i> ${d.tersedia === 0 ? 'Kamar penuh pada tanggal ini.' : `Hanya tersisa ${d.tersedia} unit.`} Coba tanggal atau kamar lain.</span>`
        );
        $('#tombol-pesan').prop('disabled', !d.cukup);
    }).catch(function (err) {
        if (nomor !== permintaanCek) return;
        resetRingkasan();
        $('#error-tanggal').text(err.message);
    });
}


/* ------------------------------------------------------------
   KALENDER KETERSEDIAAN
   Data: GET api/availability.php?room_type_id=..&bulan=YYYY-MM
   Klik pertama = check-in, klik kedua = check-out. Tanggal yang
   dipilih mengisi input #check_in / #check_out lalu harga dicek ulang.
   ------------------------------------------------------------ */
const NAMA_BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
const HARI_INI = $('#check_in').attr('min');          // tanggal hari ini versi server (WIB)
const BULAN_INI = HARI_INI.slice(0, 7);
let kalBulan = BULAN_INI;
let kalStok = {};                                       // cache: { 'YYYY-MM-DD': {sisa, status} } semua bulan yang pernah dimuat
let kalPermintaan = 0;

function geserBulan(bulan, n) {
    const d = new Date(bulan + '-01T00:00:00Z');
    d.setUTCMonth(d.getUTCMonth() + n);
    return d.toISOString().slice(0, 7);
}

/** Bisa dipakai menginap malam itu? (tidak lewat & sisa cukup untuk jumlah unit yang diminta) */
function malamBisa(tgl) {
    const h = kalStok[tgl];
    const unit = Math.max(1, Number($('#jumlah_unit').val()) || 1);
    return !!h && h.status !== 'LEWAT' && h.sisa >= unit;
}

function petunjuk(teks, kelas) {
    $('#kal-petunjuk').attr('class', 'small mt-2 ' + (kelas || 'text-secondary')).text(teks);
}

function muatKalender() {
    const kamarId = $('#room_type_id').val();
    $('#kal-judul').text(NAMA_BULAN[Number(kalBulan.slice(5, 7)) - 1] + ' ' + kalBulan.slice(0, 4));
    $('#kal-sebelum').prop('disabled', kalBulan <= BULAN_INI);
    $('#kal-sesudah').prop('disabled', kalBulan >= geserBulan(BULAN_INI, 12));
    if (!kamarId) {
        $('#kal-grid').empty();
        return petunjuk('Pilih jenis kamar untuk melihat ketersediaan.');
    }
    const nomor = ++kalPermintaan;
    $('#kal-grid').html('<div class="placeholder-glow" style="grid-column:1/-1"><span class="placeholder col-12" style="height:12rem"></span></div>');
    api('GET', 'availability.php', { room_type_id: kamarId, bulan: kalBulan })
        .then(function (d) {
            if (nomor !== kalPermintaan) return;
            d.hari.forEach(h => { kalStok[h.tanggal] = { sisa: h.sisa, status: h.status }; });
            gambarKalender(d.hari);
            if (!$('#check_in').val()) petunjuk('Klik tanggal check-in di kalender, lalu tanggal check-out.');
        })
        .catch(function (err) {
            if (nomor !== kalPermintaan) return;
            $('#kal-grid').html(`<div class="text-danger small" style="grid-column:1/-1">${esc(err.message)}</div>`);
        });
}

function gambarKalender(hari) {
    hari = hari || Object.keys(kalStok).filter(t => t.startsWith(kalBulan)).sort().map(t => Object.assign({ tanggal: t }, kalStok[t]));
    if (!hari.length) return;
    const ci = $('#check_in').val(), co = $('#check_out').val();
    const unit = Math.max(1, Number($('#jumlah_unit').val()) || 1);
    const offset = (new Date(hari[0].tanggal + 'T00:00:00Z').getUTCDay() + 6) % 7;   // Senin = kolom pertama

    let html = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'].map(n => `<div class="kal-nama-hari" aria-hidden="true">${n}</div>`).join('');
    html += '<div></div>'.repeat(offset);
    hari.forEach(function (h) {
        const tgl = Number(h.tanggal.slice(8));
        let kelas, ket;
        if (h.status === 'LEWAT') { kelas = 'lewat'; ket = ''; }
        else if (h.sisa === 0 || h.sisa < unit) { kelas = 'penuh'; ket = h.sisa === 0 ? 'penuh' : 'sisa ' + h.sisa; }
        else { kelas = h.status === 'SEDIKIT' ? 'sedikit' : 'tersedia'; ket = 'sisa ' + h.sisa; }

        const terpilih = h.tanggal === ci || h.tanggal === co;
        const rentang = ci && co && h.tanggal > ci && h.tanggal < co;
        // Tanggal penuh tetap boleh diklik sebagai CHECK-OUT (malam itu tidak ditempati)
        const bisaCheckout = ci && !co && h.tanggal > ci;
        const mati = h.status === 'LEWAT' || (kelas === 'penuh' && !bisaCheckout);
        const label = `${tgl} ${NAMA_BULAN[Number(h.tanggal.slice(5, 7)) - 1]}${ket ? ', ' + ket : ''}`;

        html += `<button type="button" class="kal-hari ${kelas}${terpilih ? ' terpilih' : ''}${rentang ? ' rentang' : ''}"
                    data-tanggal="${h.tanggal}" aria-label="${label}" aria-pressed="${terpilih}" ${mati ? 'disabled' : ''}>
                    ${tgl}<small>${ket || '&nbsp;'}</small></button>`;
    });
    $('#kal-grid').html(html);
}

function pilihTanggal(tgl) {
    const ci = $('#check_in').val(), co = $('#check_out').val();

    // Klik pertama (atau mulai ulang): tentukan check-in
    if (!ci || co || tgl <= ci) {
        if (!malamBisa(tgl)) return petunjuk('Tanggal itu penuh, pilih tanggal check-in lain.', 'text-danger');
        $('#check_in').val(tgl);
        $('#check_out').val('').attr('min', tambahHari(tgl, 1));
        gambarKalender();
        cekKetersediaan();
        return petunjuk('Check-in ' + tglIndo(tgl) + '. Sekarang klik tanggal check-out.', 'text-primary');
    }

    // Klik kedua: check-out. Semua malam dari check-in sampai sehari sebelum check-out harus tersedia.
    for (let t = ci; t < tgl; t = tambahHari(t, 1)) {
        if (kalStok[t] && !malamBisa(t)) {
            return petunjuk(`Malam ${tglIndo(t)} sudah penuh. Pilih check-out paling lambat ${tglIndo(t)}, atau tanggal lain.`, 'text-danger');
        }
    }
    $('#check_out').val(tgl);
    gambarKalender();
    cekKetersediaan();
    const malam = Math.round((new Date(tgl) - new Date(ci)) / 864e5);
    petunjuk(`${tglIndo(ci)} – ${tglIndo(tgl)} (${malam} malam). Klik tanggal lain untuk mengubah.`, 'text-success');
}

function tglIndo(tgl) {
    return Number(tgl.slice(8)) + ' ' + NAMA_BULAN[Number(tgl.slice(5, 7)) - 1].slice(0, 3);
}

$(function () {
    api('GET', 'kamar.php').then(function (daftar) {
        daftarKamar = daftar;
        const awal = Number($('#room_type_id').data('awal'));
        $('#room_type_id').html(
            '<option value="">Pilih jenis kamar</option>' +
            daftar.map(k => `<option value="${k.id}" ${k.id === awal ? 'selected' : ''}>${esc(k.nama)} · ${rupiah(k.tarif_per_malam)}/malam</option>`).join('')
        );
        cekKetersediaan();
        muatKalender();
    }).catch(err => toast(err.message, 'danger'));

    // Kalender: navigasi bulan, klik tanggal, dan ikut berubah saat kamar/unit/tanggal diganti
    $('#kal-sebelum').on('click', () => { kalBulan = geserBulan(kalBulan, -1); muatKalender(); });
    $('#kal-sesudah').on('click', () => { kalBulan = geserBulan(kalBulan, 1); muatKalender(); });
    $('#kal-grid').on('click', '.kal-hari', function () { pilihTanggal(this.dataset.tanggal); });
    $('#room_type_id').on('change', () => { kalStok = {}; muatKalender(); });
    $('#jumlah_unit').on('change', () => gambarKalender());

    // Check-out minimal sehari setelah check-in
    $('#check_in').on('change', function () {
        if (!this.value) return;
        const minCo = tambahHari(this.value, 1);
        $('#check_out').attr('min', minCo);
        if (!$('#check_out').val() || $('#check_out').val() <= this.value) {
            $('#check_out').val(minCo);
        }
    });

    $('#room_type_id, #check_in, #check_out, #jumlah_unit, #dengan_asuransi').on('change', cekKetersediaan);

    // Tanggal diketik manual -> kalender ikut menandai (dipasang setelah pengisi otomatis check-out di atas)
    $('#check_in, #check_out').on('change', function () {
        const ci = $('#check_in').val();
        if (ci && ci.slice(0, 7) !== kalBulan && ci.slice(0, 7) >= BULAN_INI) { kalBulan = ci.slice(0, 7); muatKalender(); }
        else gambarKalender();
    });

    $('#form-reservasi').on('submit', function (e) {
        e.preventDefault();
        if (!stokCukup) return;
        const $form = $(this);
        const $btn = $('#tombol-pesan');
        const data = {
            room_type_id: Number($('#room_type_id').val()),
            check_in: $('#check_in').val(),
            check_out: $('#check_out').val(),
            jumlah_unit: Number($('#jumlah_unit').val()),
            nama_tamu: $('#nama_tamu').val(),
            email_tamu: $('#email_tamu').val(),
            telepon_tamu: $('#telepon_tamu').val(),
            dengan_asuransi: $('#dengan_asuransi').is(':checked'),
        };
        bersihkanErrorForm($form);
        setLoading($btn, true);

        api('POST', 'bookings.php', data)
            .then(res => { window.location.href = res.redirect; })
            .catch(function (err) {
                if (err.errors && err.errors.tanggal) $('#error-tanggal').text(err.errors.tanggal);
                tampilkanErrorForm($form, err);
                setLoading($btn, false);
                cekKetersediaan();
                kalStok = {}; muatKalender();   // stok mungkin baru berubah
            });
    });
});