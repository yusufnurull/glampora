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

$(function () {
    api('GET', 'kamar.php').then(function (daftar) {
        daftarKamar = daftar;
        const awal = Number($('#room_type_id').data('awal'));
        $('#room_type_id').html(
            '<option value="">Pilih jenis kamar</option>' +
            daftar.map(k => `<option value="${k.id}" ${k.id === awal ? 'selected' : ''}>${esc(k.nama)} · ${rupiah(k.tarif_per_malam)}/malam</option>`).join('')
        );
        cekKetersediaan();
    }).catch(err => toast(err.message, 'danger'));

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
            });
    });
});