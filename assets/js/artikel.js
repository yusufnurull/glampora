/* DAFTAR ARTIKEL — Penanggung jawab: FRONTEND 1 (memakai kartuArtikel() dari beranda.js) */
$(function () {
    api('GET', 'artikel.php')
        .then(daftar => $('#daftar-artikel').html(daftar.length
            ? daftar.map(kartuArtikel).join('')
            : '<p class="text-secondary">Belum ada artikel.</p>'))
        .catch(err => $('#daftar-artikel').html(`<div class="alert alert-danger">${esc(err.message)}</div>`));
});