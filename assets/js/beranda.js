/* LANDING PAGE — Penanggung jawab: FRONTEND 1 */

/** Kartu kamar (dipakai juga di halaman lain bila perlu). */
function kartuKamar(k) {
    return `
        <div class="col-sm-6 col-lg-3">
            <article class="card kartu-kamar h-100 border-0 shadow-sm">
                <img src="${esc(k.foto_url)}" class="card-img-top" alt="Foto ${esc(k.nama)}">
                <div class="card-body d-flex flex-column">
                    <span class="badge text-bg-light align-self-start mb-2">${esc(k.kategori)}</span>
                    <h3 class="h5">${esc(k.nama)}</h3>
                    <p class="small text-secondary">${esc(k.deskripsi)}</p>
                    <ul class="small list-unstyled text-secondary mb-3">
                        <li><i class="bi bi-people" aria-hidden="true"></i> Maks. ${k.kapasitas} tamu/unit</li>
                        <li><i class="bi bi-stars" aria-hidden="true"></i> ${esc(k.fasilitas.slice(0, 3).join(', '))}</li>
                    </ul>
                    <div class="mt-auto d-flex justify-content-between align-items-center">
                        <div><span class="fw-bold">${rupiah(k.tarif_per_malam)}</span><span class="small text-secondary">/malam</span></div>
                        <a href="${BASE_URL}/reservasi.php?kamar=${k.id}" class="btn btn-sm btn-primary">Pesan</a>
                    </div>
                </div>
            </article>
        </div>`;
}

function kartuArtikel(a) {
    return `
        <div class="col-md-4">
            <article class="card kartu-artikel h-100 border-0 shadow-sm">
                <img src="${esc(a.cover_url)}" class="card-img-top" alt="">
                <div class="card-body">
                    <p class="small text-secondary mb-1">${esc(a.tanggal)}</p>
                    <h3 class="h5"><a href="${BASE_URL}/artikel_detail.php?slug=${encodeURIComponent(a.slug)}" class="stretched-link text-decoration-none text-reset">${esc(a.judul)}</a></h3>
                    <p class="small text-secondary mb-0">${esc(a.ringkasan)}</p>
                </div>
            </article>
        </div>`;
}

$(function () {
    const $slides = $('.hero-slide');
    if ($slides.length > 1) {
        let idx = 0;
        setInterval(function () {
            $slides.eq(idx).removeClass('active');
            idx = (idx + 1) % $slides.length;
            $slides.eq(idx).addClass('active');
        }, 4000);
    }

    if (!$('#daftar-kamar').length) return; // file ini juga dipakai artikel.php hanya untuk kartuArtikel()

    api('GET', 'kamar.php')
        .then(daftar => $('#daftar-kamar').html(daftar.length ? daftar.map(kartuKamar).join('') : '<p class="text-secondary">Belum ada kamar.</p>'))
        .catch(err => $('#daftar-kamar').html(`<div class="alert alert-danger">${esc(err.message)}</div>`));

    api('GET', 'artikel.php')
        .then(daftar => $('#daftar-artikel').html(daftar.slice(0, 3).map(kartuArtikel).join('')))
        .catch(() => $('#daftar-artikel').empty());
});
