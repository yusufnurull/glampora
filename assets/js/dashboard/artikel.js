/* KELOLA ARTIKEL — Penanggung jawab: FRONTEND 2 */
let daftarArtikel = [];
let idArtikelDiedit = null;
const modalArtikel = new bootstrap.Modal('#modal-artikel');
const slugify = teks => teks.toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '') || 'artikel';

function muatArtikel() {
    $('#tabel-artikel').html(barisInfo(6, 'Memuat...'));
    api('GET', 'artikel.php', { semua: 1 }).then(function (daftar) {
        daftarArtikel = daftar;
        if (!daftar.length) return $('#tabel-artikel').html(barisInfo(6, 'Belum ada artikel.'));
        $('#tabel-artikel').html(daftar.map(a => `
            <tr>
                <td><img src="${esc(a.cover_url)}" alt="" class="thumb"></td>
                <td class="wrap fw-semibold">${esc(a.judul)}<div class="small text-secondary fw-normal">${esc(a.ringkasan)}</div></td>
                <td>${esc(a.penulis || '-')}</td>
                <td>${esc(a.tanggal)}</td>
                <td>${a.is_published ? '<span class="badge text-bg-success">Terbit</span>' : '<span class="badge text-bg-secondary">Draf</span>'}</td>
                <td class="text-end">
                    <a class="btn btn-sm btn-outline-secondary" href="${BASE_URL}/artikel_detail.php?slug=${encodeURIComponent(a.slug)}" target="_blank" aria-label="Lihat ${esc(a.judul)}"><i class="bi bi-eye"></i></a>
                    <button class="btn btn-sm btn-outline-primary" data-ubah="${a.id}"><i class="bi bi-pencil" aria-hidden="true"></i> Ubah</button>
                    <button class="btn btn-sm btn-outline-danger" data-hapus="${a.id}" aria-label="Hapus ${esc(a.judul)}"><i class="bi bi-trash"></i></button>
                </td>
            </tr>`).join(''));
    }).catch(err => $('#tabel-artikel').html(barisInfo(6, err.message)));
}

function bukaModalArtikel(a) {
    const $form = $('#form-artikel');
    $form[0].reset();
    bersihkanErrorForm($form);
    idArtikelDiedit = a ? a.id : null;
    $('#judul-modal-artikel').text(a ? 'Ubah artikel' : 'Tulis artikel');
    if (a) {
        $('#a-judul').val(a.judul);
        $('#a-ringkasan').val(a.ringkasan);
        $('#a-isi').val(a.isi);
        $('#a-terbit').prop('checked', a.is_published);
    }
    $('#pratinjau-slug').text(slugify($('#a-judul').val()));
    modalArtikel.show();
}

$(function () {
    muatArtikel();
    $('#tombol-tambah-artikel').on('click', () => bukaModalArtikel(null));
    $('#a-judul').on('input', function () { $('#pratinjau-slug').text(slugify(this.value)); });
    $('#tabel-artikel').on('click', '[data-ubah]', function () {
        bukaModalArtikel(daftarArtikel.find(a => a.id === Number($(this).data('ubah'))));
    });

    $('#form-artikel').on('submit', function (e) {
        e.preventDefault();
        const $form = $(this);
        const $btn = $('#tombol-simpan-artikel');
        const data = new FormData(this);
        data.set('is_published', $('#a-terbit').is(':checked') ? '1' : '0');
        setLoading($btn, true);
        api('POST', 'artikel.php' + (idArtikelDiedit ? '?id=' + idArtikelDiedit : ''), data)
            .then(() => { modalArtikel.hide(); toast('Artikel disimpan.'); muatArtikel(); })
            .catch(err => tampilkanErrorForm($form, err))
            .finally(() => setLoading($btn, false));
    });

    $('#tabel-artikel').on('click', '[data-hapus]', async function () {
        const a = daftarArtikel.find(x => x.id === Number($(this).data('hapus')));
        if (!await konfirmasi(`Hapus artikel "${a.judul}"?`, 'Hapus')) return;
        api('DELETE', 'artikel.php?id=' + a.id)
            .then(() => { toast('Artikel dihapus.'); muatArtikel(); })
            .catch(err => toast(err.message, 'danger'));
    });
});
