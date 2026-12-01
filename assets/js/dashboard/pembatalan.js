/* PERSETUJUAN PEMBATALAN — Penanggung jawab: FRONTEND 2 */
let statusAktif = 'PENDING';
let daftarPengajuan = [];
let pengajuanDipilih = null;
const modalProses = new bootstrap.Modal('#modal-proses');

function muatPembatalan() {
    $('#tabel-pembatalan').html(barisInfo(8, 'Memuat...'));
    api('GET', 'cancellations.php', { status: statusAktif }).then(function (daftar) {
        daftarPengajuan = daftar;
        if (statusAktif === 'PENDING') $('#jumlah-pending').text(daftar.length);
        if (!daftar.length) {
            $('#tabel-pembatalan').html(barisInfo(8, statusAktif === 'PENDING' ? 'Tidak ada pengajuan yang menunggu.' : 'Belum ada riwayat.'));
            return;
        }
        $('#tabel-pembatalan').html(daftar.map(c => {
            const refund = c.status === 'PENDING'
                ? `<span class="text-secondary">Perkiraan</span><br>${c.perkiraan_refund.persen}% · ${rupiah(c.perkiraan_refund.jumlah)}`
                : (c.status === 'APPROVED' ? `${c.persen_refund}% · ${rupiah(c.jumlah_refund)}` : '–');
            const aksi = c.status === 'PENDING' ? `
                <div class="btn-group btn-group-sm">
                    <button class="btn btn-success" data-aksi="terima" data-id="${c.id}"><i class="bi bi-check-lg" aria-hidden="true"></i> Terima</button>
                    <button class="btn btn-outline-danger" data-aksi="tolak" data-id="${c.id}"><i class="bi bi-x-lg" aria-hidden="true"></i> Tolak</button>
                </div>` : `<small class="text-secondary">${esc(c.diproses_oleh || '')}<br>${esc(c.diproses_at || '')}</small>`;
            return `
                <tr>
                    <td class="fw-semibold">${esc(c.kode)}<div class="small text-secondary">${esc(c.kamar)} · ${c.jumlah_unit} unit</div></td>
                    <td>${esc(c.nama_tamu)}<div class="small text-secondary">Diajukan ${esc(c.diajukan)}</div></td>
                    <td>${esc(c.check_in_teks)} – ${esc(c.check_out_teks)}</td>
                    <td>${c.dengan_asuransi ? '<span class="badge text-bg-success">Ya</span>' : '<span class="badge text-bg-light">Tidak</span>'}</td>
                    <td class="wrap">${esc(c.alasan)}${c.catatan_admin ? `<div class="small text-secondary mt-1"><i class="bi bi-chat-left-text"></i> ${esc(c.catatan_admin)}</div>` : ''}</td>
                    <td>${refund}</td>
                    <td>${badgeStatus(c.status)}</td>
                    <td>${aksi}</td>
                </tr>`;
        }).join(''));
    }).catch(err => $('#tabel-pembatalan').html(barisInfo(8, err.message)));
}

function bukaModalProses(id, aksi) {
    pengajuanDipilih = daftarPengajuan.find(c => c.id === id);
    const c = pengajuanDipilih;
    const terima = aksi === 'terima';
    const $form = $('#form-proses');
    bersihkanErrorForm($form);
    $form[0].reset();
    $form.find('[name=aksi]').val(aksi);
    $('#judul-proses').text((terima ? 'Terima' : 'Tolak') + ' pembatalan ' + c.kode);
    $('#ringkasan-proses').html(`
        <dt class="col-5">Tamu</dt><dd class="col-7">${esc(c.nama_tamu)}</dd>
        <dt class="col-5">Check-in</dt><dd class="col-7">${esc(c.check_in_teks)}</dd>
        <dt class="col-5">Harga kamar</dt><dd class="col-7">${rupiah(c.subtotal)}</dd>
        <dt class="col-5">Aturan</dt><dd class="col-7">${esc(c.perkiraan_refund.keterangan)}</dd>
        <dt class="col-5">Refund</dt><dd class="col-7 fw-semibold">${terima ? c.perkiraan_refund.persen + '% · ' + rupiah(c.perkiraan_refund.jumlah) : 'Tidak ada (pengajuan ditolak)'}</dd>`);
    $('#bantuan-catatan').text(terima
        ? 'Opsional. Contoh: "Refund ditransfer ke BCA a.n. tamu pada 20 Nov". Jika kosong, catatan dibuat otomatis.'
        : 'Wajib diisi: jelaskan alasan penolakan kepada tamu.');
    $('#tombol-proses').attr('class', 'btn ' + (terima ? 'btn-success' : 'btn-danger'))
        .text(terima ? 'Terima & batalkan booking' : 'Tolak pengajuan');
    modalProses.show();
}

$(function () {
    muatPembatalan();

    $('.nav-tabs .nav-link').on('click', function () {
        $('.nav-tabs .nav-link').removeClass('active');
        $(this).addClass('active');
        statusAktif = $(this).data('status');
        muatPembatalan();
    });

    $('#tabel-pembatalan').on('click', '[data-aksi]', function () {
        bukaModalProses(Number($(this).data('id')), $(this).data('aksi'));
    });

    $('#form-proses').on('submit', function (e) {
        e.preventDefault();
        const $form = $(this);
        const $btn = $('#tombol-proses');
        const data = { aksi: $form.find('[name=aksi]').val(), catatan: $form.find('[name=catatan]').val() };
        setLoading($btn, true);
        api('PUT', 'cancellations.php?id=' + pengajuanDipilih.id, data)
            .then(function () {
                modalProses.hide();
                toast(data.aksi === 'terima' ? 'Pembatalan disetujui. Stok kamar sudah dilepas.' : 'Pengajuan ditolak.');
                muatPembatalan();
            })
            .catch(err => tampilkanErrorForm($form, err))
            .finally(() => setLoading($btn, false));
    });
});
