/* KELOLA JENIS KAMAR & KATEGORI — Penanggung jawab: FRONTEND 2 */
let daftarKamar = [];
let idKamarDiedit = null;
const modalKamar = new bootstrap.Modal('#modal-kamar');
const FOTO_DEFAULT = $('#pratinjau-foto').attr('src');

// ---------------- Kategori ----------------
function muatKategori() {
    return api('GET', 'kategori.php').then(function (daftar) {
        $('#k-kategori').html('<option value="">Pilih kategori</option>' +
            daftar.map(k => `<option value="${k.id}">${esc(k.nama)}</option>`).join(''));
        $('#daftar-kategori').html(daftar.map(k => `
            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                <span>${esc(k.nama)} <span class="badge text-bg-light">${k.jumlah_kamar}</span></span>
                <span>
                    <button class="btn btn-sm btn-link" data-ubah-kategori="${k.id}" data-nama="${esc(k.nama)}" aria-label="Ubah ${esc(k.nama)}"><i class="bi bi-pencil"></i></button>
                    <button class="btn btn-sm btn-link text-danger" data-hapus-kategori="${k.id}" aria-label="Hapus ${esc(k.nama)}"><i class="bi bi-trash"></i></button>
                </span>
            </li>`).join(''));
    });
}

// ---------------- Kamar ----------------
function muatKamar() {
    $('#tabel-kamar').html(barisInfo(8, 'Memuat...'));
    api('GET', 'kamar.php', { semua: 1 }).then(function (daftar) {
        daftarKamar = daftar;
        if (!daftar.length) return $('#tabel-kamar').html(barisInfo(8, 'Belum ada jenis kamar.'));
        $('#tabel-kamar').html(daftar.map(k => `
            <tr>
                <td><img src="${esc(k.foto_url)}" alt="" class="thumb"></td>
                <td class="fw-semibold">${esc(k.nama)}</td>
                <td>${esc(k.kategori)}</td>
                <td>${k.kapasitas} tamu</td>
                <td>${k.total_stok} unit</td>
                <td class="text-end">${rupiah(k.tarif_per_malam)}</td>
                <td>${k.is_active ? '<span class="badge text-bg-success">Aktif</span>' : '<span class="badge text-bg-secondary">Nonaktif</span>'}</td>
                <td class="text-end">
                    <button class="btn btn-sm btn-outline-primary" data-ubah="${k.id}"><i class="bi bi-pencil" aria-hidden="true"></i> Ubah</button>
                    <button class="btn btn-sm btn-outline-danger" data-hapus="${k.id}" aria-label="Hapus ${esc(k.nama)}"><i class="bi bi-trash" aria-hidden="true"></i></button>
                </td>
            </tr>`).join(''));
    }).catch(err => $('#tabel-kamar').html(barisInfo(8, err.message)));
}

function bukaModalKamar(kamar) {
    const $form = $('#form-kamar');
    $form[0].reset();
    bersihkanErrorForm($form);
    idKamarDiedit = kamar ? kamar.id : null;
    $('#judul-modal-kamar').text(kamar ? 'Ubah ' + kamar.nama : 'Tambah kamar');
    $('#pratinjau-foto').attr('src', kamar ? kamar.foto_url : FOTO_DEFAULT);
    $('#wadah-hapus-foto').toggleClass('d-none', !(kamar && kamar.foto));
    if (kamar) {
        $('#k-nama').val(kamar.nama);
        $('#k-kategori').val(kamar.category_id);
        $('#k-deskripsi').val(kamar.deskripsi);
        $('#k-kapasitas').val(kamar.kapasitas);
        $('#k-stok').val(kamar.total_stok);
        $('#k-tarif').val(kamar.tarif_per_malam);
        $('#k-fasilitas').val(kamar.fasilitas_teks);
        $('#k-aktif').prop('checked', kamar.is_active);
    }
    modalKamar.show();
}

$(function () {
    muatKategori().then(muatKamar).catch(err => toast(err.message, 'danger'));

    $('#tombol-tambah-kamar').on('click', () => bukaModalKamar(null));
    $('#tabel-kamar').on('click', '[data-ubah]', function () {
        bukaModalKamar(daftarKamar.find(k => k.id === Number($(this).data('ubah'))));
    });

    // Pratinjau foto sebelum diunggah
    $('#k-foto').on('change', function () {
        const file = this.files[0];
        if (file) $('#pratinjau-foto').attr('src', URL.createObjectURL(file));
    });

    $('#form-kamar').on('submit', function (e) {
        e.preventDefault();
        const $form = $(this);
        const $btn = $('#tombol-simpan-kamar');
        const data = new FormData(this);
        data.set('is_active', $('#k-aktif').is(':checked') ? '1' : '0');
        setLoading($btn, true);
        api('POST', 'kamar.php' + (idKamarDiedit ? '?id=' + idKamarDiedit : ''), data)
            .then(function () {
                modalKamar.hide();
                toast(idKamarDiedit ? 'Kamar diperbarui.' : 'Kamar ditambahkan.');
                muatKamar();
                muatKategori();
            })
            .catch(err => tampilkanErrorForm($form, err))
            .finally(() => setLoading($btn, false));
    });

    $('#tabel-kamar').on('click', '[data-hapus]', async function () {
        const kamar = daftarKamar.find(k => k.id === Number($(this).data('hapus')));
        if (!await konfirmasi(`Hapus "${kamar.nama}"? Jika kamar sudah pernah dipesan, kamar hanya akan dinonaktifkan.`, 'Hapus')) return;
        api('DELETE', 'kamar.php?id=' + kamar.id)
            .then(res => { toast(res.dinonaktifkan ? 'Kamar sudah pernah dipesan, jadi dinonaktifkan.' : 'Kamar dihapus.'); muatKamar(); muatKategori(); })
            .catch(err => toast(err.message, 'danger'));
    });

    // Kategori: tambah, ubah, hapus
    $('#form-kategori').on('submit', function (e) {
        e.preventDefault();
        const $form = $(this);
        api('POST', 'kategori.php', { nama: $('#nama-kategori').val() })
            .then(() => { $form[0].reset(); bersihkanErrorForm($form); toast('Kategori ditambahkan.'); muatKategori(); })
            .catch(err => toast(err.message, 'danger'));
    });

    $('#daftar-kategori').on('click', '[data-ubah-kategori]', function () {
        const nama = prompt('Nama kategori baru:', $(this).data('nama'));
        if (!nama) return;
        api('PUT', 'kategori.php?id=' + $(this).data('ubah-kategori'), { nama: nama })
            .then(() => { toast('Kategori diperbarui.'); muatKategori(); muatKamar(); })
            .catch(err => toast(err.message, 'danger'));
    });

    $('#daftar-kategori').on('click', '[data-hapus-kategori]', async function () {
        if (!await konfirmasi('Hapus kategori ini?', 'Hapus')) return;
        api('DELETE', 'kategori.php?id=' + $(this).data('hapus-kategori'))
            .then(() => { toast('Kategori dihapus.'); muatKategori(); })
            .catch(err => toast(err.message, 'danger'));
    });
});
