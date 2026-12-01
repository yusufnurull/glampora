/* MANAJEMEN AKUN — Penanggung jawab: FRONTEND 2 */
let daftarAkun = [];
let idAkunDiedit = null;
const modalAkun = new bootstrap.Modal('#modal-akun');

function muatAkun() {
    $('#tabel-akun').html(barisInfo(7, 'Memuat...'));
    api('GET', 'akun.php', Object.fromEntries(new FormData($('#filter-akun')[0]))).then(function (daftar) {
        daftarAkun = daftar;
        if (!daftar.length) return $('#tabel-akun').html(barisInfo(7, 'Tidak ada akun.'));
        const warnaRole = { ADMIN: 'danger', STAFF: 'primary', USER: 'secondary' };
        $('#tabel-akun').html(daftar.map(u => `
            <tr class="${u.is_active ? '' : 'table-light text-secondary'}">
                <td class="fw-semibold">${esc(u.nama)}</td>
                <td>${esc(u.email)}</td>
                <td>${esc(u.telepon || '-')}</td>
                <td><span class="badge text-bg-${warnaRole[u.role]}">${u.role}</span></td>
                <td>${u.is_active ? 'Aktif' : 'Nonaktif'}</td>
                <td>${esc(u.tanggal_daftar)}</td>
                <td class="text-end"><button class="btn btn-sm btn-outline-primary" data-ubah="${u.id}"><i class="bi bi-pencil" aria-hidden="true"></i> Ubah</button></td>
            </tr>`).join(''));
    }).catch(err => $('#tabel-akun').html(barisInfo(7, err.message)));
}

function bukaModalAkun(u) {
    const $form = $('#form-akun');
    $form[0].reset();
    bersihkanErrorForm($form);
    idAkunDiedit = u ? u.id : null;
    $('#judul-modal-akun').text(u ? 'Ubah akun ' + u.email : 'Tambah akun');
    $('#u-email').prop('disabled', !!u);              // email tidak bisa diubah
    $('#wadah-aktif').toggleClass('d-none', !u);
    $('#label-password').text(u ? 'Reset password (opsional)' : 'Password');
    $('#bantuan-password').text(u ? 'Kosongkan jika tidak ingin mengganti password.' : 'Minimal 8 karakter.');
    if (u) {
        $('#u-nama').val(u.nama);
        $('#u-email').val(u.email);
        $('#u-telepon').val(u.telepon || '');
        $('#u-role').val(u.role);
        $('#u-aktif').prop('checked', u.is_active);
    }
    modalAkun.show();
}

$(function () {
    muatAkun();
    $('#filter-akun').on('submit', function (e) { e.preventDefault(); muatAkun(); });
    $('#tombol-tambah-akun').on('click', () => bukaModalAkun(null));
    $('#tabel-akun').on('click', '[data-ubah]', function () {
        bukaModalAkun(daftarAkun.find(u => u.id === Number($(this).data('ubah'))));
    });

    $('#form-akun').on('submit', function (e) {
        e.preventDefault();
        const $form = $(this);
        const $btn = $('#tombol-simpan-akun');
        const data = {
            nama: $('#u-nama').val(), telepon: $('#u-telepon').val(), role: $('#u-role').val(),
            password: $('#u-password').val(),
        };
        let permintaan;
        if (idAkunDiedit) {
            data.is_active = $('#u-aktif').is(':checked');
            if (!data.password) delete data.password;
            permintaan = api('PUT', 'akun.php?id=' + idAkunDiedit, data);
        } else {
            data.email = $('#u-email').val();
            permintaan = api('POST', 'akun.php', data);
        }
        setLoading($btn, true);
        permintaan
            .then(() => { modalAkun.hide(); toast('Akun disimpan.'); muatAkun(); })
            .catch(err => tampilkanErrorForm($form, err))
            .finally(() => setLoading($btn, false));
    });
});
