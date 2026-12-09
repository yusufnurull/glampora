/* ============================================================
   FUNGSI BANTU JAVASCRIPT BERSAMA — Penanggung jawab: FRONTEND 2
   Dipakai oleh semua halaman (user & dashboard). Butuh jQuery.
   ============================================================ */
const BASE_URL = document.body.dataset.baseUrl || '';

/**
 * Panggil API backend dan kembalikan Promise berisi `data` dari response.
 *
 *   api('GET', 'kamar.php').then(daftar => ...)
 *   api('POST', 'bookings.php', { room_type_id: 1, ... })
 *   api('POST', 'kamar.php?id=3', new FormData(form))      // untuk upload file
 *
 * Jika gagal, Promise ditolak dengan Error berisi .message (pesan dari server)
 * dan .errors (per field).
 */
function api(method, endpoint, data) {
    const opsi = { url: BASE_URL + '/api/' + endpoint, method: method, dataType: 'json' };
        // Hosting gratis hanya mengizinkan GET & POST, jadi PUT/DELETE dikirim sebagai POST
    // dengan header X-HTTP-Method-Override (dibaca oleh api_mulai() di backend).
    if (method === 'PUT' || method === 'PATCH' || method === 'DELETE') {
        opsi.method = 'POST';
        opsi.headers = { 'X-HTTP-Method-Override': method };
        opsi.url += (opsi.url.includes('?') ? '&' : '?') + '_method=' + method;
    }
    if (data instanceof FormData) {
        opsi.data = data;
        opsi.processData = false;
        opsi.contentType = false;
    } else if (method === 'GET') {
        opsi.data = data;
    } else if (data !== undefined) {
        opsi.data = JSON.stringify(data);
        opsi.contentType = 'application/json';
    }
    // jQuery otomatis menambahkan header X-Requested-With yang diwajibkan backend
    return new Promise(function (resolve, reject) {
        $.ajax(opsi)
            .done(function (res) { resolve(res.data); })
            .fail(function (xhr) {
                const res = xhr.responseJSON || {};
                const err = new Error(res.message || 'Tidak dapat terhubung ke server. Coba lagi.');
                err.errors = res.errors || {};
                err.status = xhr.status;
                reject(err);
            });
    });
}

/** Format angka ke Rupiah: 1500000 -> "Rp1.500.000" */
function rupiah(angka) {
    return 'Rp' + Number(angka || 0).toLocaleString('id-ID');
}

/** Escape teks sebelum dimasukkan ke HTML (mencegah XSS). */
function esc(teks) {
    return $('<div>').text(teks == null ? '' : String(teks)).html();
}

/** Label & warna badge untuk setiap status booking / pembatalan. */
const STATUS = {
    PENDING_PAYMENT: ['Menunggu Pembayaran', 'warning'],
    CONFIRMED:       ['Terkonfirmasi', 'success'],
    CHECKED_IN:      ['Sudah Check-in', 'primary'],
    COMPLETED:       ['Selesai', 'secondary'],
    CANCELLED:       ['Dibatalkan', 'danger'],
    PENDING:         ['Menunggu', 'warning'],
    APPROVED:        ['Disetujui', 'success'],
    REJECTED:        ['Ditolak', 'danger'],
};
function badgeStatus(status) {
    const [label, warna] = STATUS[status] || [status, 'secondary'];
    const teksGelap = warna === 'warning' ? ' text-dark' : '';
    return `<span class="badge text-bg-${warna}${teksGelap}">${esc(label)}</span>`;
}

/** Notifikasi kecil di pojok layar. tipe: success | danger | warning | info */
function toast(pesan, tipe = 'success') {
    let wadah = $('#wadah-toast');
    if (!wadah.length) {
        wadah = $('<div id="wadah-toast" class="toast-container position-fixed bottom-0 end-0 p-3" aria-live="polite"></div>').appendTo('body');
    }
    const el = $(`
        <div class="toast align-items-center text-bg-${tipe} border-0" role="status">
            <div class="d-flex">
                <div class="toast-body">${esc(pesan)}</div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Tutup"></button>
            </div>
        </div>`).appendTo(wadah);
    new bootstrap.Toast(el[0], { delay: 4000 }).show();
    el.on('hidden.bs.toast', () => el.remove());
}

/** Tampilkan error validasi dari server di bawah field yang bersangkutan. */
function tampilkanErrorForm($form, err) {
    bersihkanErrorForm($form);
    let adaField = false;
    $.each(err.errors || {}, function (nama, pesan) {
        const $input = $form.find(`[name="${nama}"]`);
        if ($input.length) {
            adaField = true;
            $input.addClass('is-invalid');
            let $fb = $input.siblings('.invalid-feedback');
            if (!$fb.length) $fb = $('<div class="invalid-feedback"></div>').insertAfter($input);
            $fb.text(pesan);
        }
    });
    const $alert = $form.find('.form-alert');
    if ($alert.length) {
        $alert.removeClass('d-none').text(err.message);
    } else if (!adaField) {
        toast(err.message, 'danger');
    }
}

function bersihkanErrorForm($form) {
    $form.find('.is-invalid').removeClass('is-invalid');
    $form.find('.form-alert').addClass('d-none').text('');
}

/** Tombol loading: setLoading($btn, true) saat proses, setLoading($btn, false) setelahnya. */
function setLoading($btn, loading) {
    if (loading) {
        $btn.data('teks-asli', $btn.html()).prop('disabled', true)
            .html('<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span> Memproses...');
    } else {
        $btn.prop('disabled', false).html($btn.data('teks-asli'));
    }
}

/** Dialog konfirmasi (pengganti confirm() bawaan browser). Mengembalikan Promise<boolean>. */
function konfirmasi(pesan, teksTombol = 'Ya, lanjutkan', warna = 'danger') {
    return new Promise(function (resolve) {
        const $m = $(`
            <div class="modal fade" tabindex="-1" aria-labelledby="judul-konfirmasi" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
                    <div class="modal-header"><h2 class="modal-title h5" id="judul-konfirmasi">Konfirmasi</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
                    <div class="modal-body">${esc(pesan)}</div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="button" class="btn btn-${warna} btn-ya">${esc(teksTombol)}</button>
                    </div>
                </div></div>
            </div>`).appendTo('body');
        const modal = new bootstrap.Modal($m[0]);
        let jawaban = false;
        $m.find('.btn-ya').on('click', function () { jawaban = true; modal.hide(); });
        $m.on('hidden.bs.modal', function () { $m.remove(); resolve(jawaban); });
        modal.show();
    });
}

/** Baris "kosong" / "memuat" untuk tabel. */
function barisInfo(kolom, teks) {
    // Saat memuat, tampilkan 3 baris kerangka (skeleton) alih-alih tulisan "Memuat..."
    if (/^memuat/i.test(teks)) {
        const sel = '<td><span class="placeholder col-8"></span></td>'.repeat(kolom);
        return `<tr class="d-none"><td colspan="${kolom}"><span class="visually-hidden">${esc(teks)}</span></td></tr>`
            + `<tr class="baris-skeleton placeholder-glow" aria-hidden="true">${sel}</tr>`.repeat(3);
    }
    return `<tr><td colspan="${kolom}" class="text-center text-secondary py-4">${esc(teks)}</td></tr>`;
}

/** Navigasi halaman sederhana. onPilih(halaman) dipanggil saat nomor diklik. */
function renderPaginasi($wadah, halaman, jumlahHalaman, onPilih) {
    $wadah.empty();
    if (jumlahHalaman <= 1) return;
    const $ul = $('<ul class="pagination pagination-sm mb-0"></ul>');
    for (let i = 1; i <= jumlahHalaman; i++) {
        $(`<li class="page-item ${i === halaman ? 'active' : ''}"><button class="page-link">${i}</button></li>`)
            .on('click', () => onPilih(i)).appendTo($ul);
    }
    $wadah.append($('<nav aria-label="Navigasi halaman"></nav>').append($ul));
}

/* ------------------------------------------------------------
   TABEL RESPONSIVE: di HP, tabel .tabel-data tampil sebagai kartu.
   Fungsi ini menyalin judul kolom (<th>) ke setiap <td> sebagai
   atribut data-label, supaya CSS bisa menampilkan "Judul: isi".
   Berjalan otomatis setiap kali isi tabel diganti lewat AJAX.
   ------------------------------------------------------------ */
function labeliTabel(tabel) {
    const judul = Array.from(tabel.querySelectorAll('thead th')).map(th => th.textContent.trim());
    tabel.querySelectorAll('tbody tr').forEach(function (tr) {
        Array.from(tr.children).forEach(function (td, i) {
            if (!td.hasAttribute('colspan')) td.setAttribute('data-label', judul[i] || '');
        });
    });
}
$(function () {
    document.querySelectorAll('table.tabel-data').forEach(function (tabel) {
        labeliTabel(tabel);
        new MutationObserver(function () { labeliTabel(tabel); })
            .observe(tabel.querySelector('tbody') || tabel, { childList: true, subtree: true });
    });
});

/* ------------------------------------------------------------
   ANIMASI SAAT SCROLL (halaman pengunjung & user)
   Judul, kartu, dan kolom di <main> + footer muncul perlahan dari
   bawah saat masuk layar. Kartu yang dimuat lewat AJAX ikut
   dianimasikan otomatis. Tidak aktif di dashboard dan bila
   pengguna memilih "kurangi gerakan".
   ------------------------------------------------------------ */
(function () {
    if (document.body.classList.contains('dashboard')) return;
    if (!('IntersectionObserver' in window)) return;
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    const TARGET = 'main h1, main h2, main .lead, main .card, main .row > [class*="col"], main .alert, .footer-situs .row > [class*="col"]';

    const pengamat = new IntersectionObserver(function (entri) {
        entri.forEach(function (e) {
            if (!e.isIntersecting) return;
            e.target.classList.add('anim-tampil');
            pengamat.unobserve(e.target);           // cukup sekali per elemen
        });
    }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });

    function pasang(akar) {
        akar.querySelectorAll(TARGET).forEach(function (el) {
            if (el.classList.contains('anim') || el.closest('.hero, .modal, .toast-container')) return;
            if (el.parentElement && el.parentElement.closest('.anim')) return;   // induknya sudah beranimasi
            // Kolom yang berjajar muncul bergantian (maks. 4 langkah)
            const urutan = Array.prototype.indexOf.call(el.parentElement.children, el);
            el.style.setProperty('--anim-jeda', (el.matches('[class*="col"]') ? (urutan % 4) * 90 : 0) + 'ms');
            el.classList.add('anim');
            pengamat.observe(el);
        });
    }

    document.documentElement.classList.add('siap-animasi');
    pasang(document);

    // Kartu kamar/artikel/riwayat yang ditambahkan lewat AJAX
    new MutationObserver(function (perubahan) {
        perubahan.forEach(function (p) {
            p.addedNodes.forEach(function (n) {
                if (n.nodeType !== 1) return;
                if (n.matches(TARGET)) pasang(n.parentElement); else pasang(n);
            });
        });
    }).observe(document.querySelector('main') || document.body, { childList: true, subtree: true });
})();

/* ------------------------------------------------------------
   MODE GELAP / TERANG
   Tema awal dipasang oleh <script> kecil di <head> (header.php),
   lalu tombol .tombol-tema menggantinya dan menyimpan pilihan
   di localStorage. Grafik Chart.js ikut menyesuaikan warna.
   ------------------------------------------------------------ */
function temaSekarang() {
    return document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'dark' : 'light';
}
function terapkanTemaGrafik() {
    if (!window.Chart) return;
    const gelap = temaSekarang() === 'dark';
    Chart.defaults.color = gelap ? '#c9d3cc' : '#5c6b62';
    Chart.defaults.borderColor = gelap ? 'rgba(255,255,255,.10)' : 'rgba(0,0,0,.08)';
    Object.values(Chart.instances || {}).forEach(function (g) {
        ['x', 'y'].forEach(function (s) {
            if (!g.options.scales || !g.options.scales[s]) return;
            g.options.scales[s].ticks.color = Chart.defaults.color;
            g.options.scales[s].grid.color = Chart.defaults.borderColor;
        });
        if (g.options.plugins && g.options.plugins.legend) g.options.plugins.legend.labels.color = Chart.defaults.color;
        g.update('none');
    });
}
function perbaruiTombolTema() {
    const gelap = temaSekarang() === 'dark';
    $('.tombol-tema').attr('aria-pressed', gelap)
        .attr('title', gelap ? 'Ganti ke mode terang' : 'Ganti ke mode gelap');
    $('.tombol-tema .d-lg-none, .tombol-tema .label-tema').text(gelap ? 'Mode terang' : 'Mode gelap');
}
$(function () {
    perbaruiTombolTema();
    terapkanTemaGrafik();
    $(document).on('click', '.tombol-tema', function () {
        const baru = temaSekarang() === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-bs-theme', baru);
        try { localStorage.setItem('tema', baru); } catch (e) { /* mode privat: abaikan */ }
        perbaruiTombolTema();
        terapkanTemaGrafik();
    });
});

/* ------------------------------------------------------------
   MASKOT "PORA" — tenda kecil yang bisa diajak ngobrol
   - Menyapa sesuai halaman, matanya mengikuti kursor, berkedip
   - Klik Pora = buka/tutup obrolan; ada tombol topik + kolom tanya
   - Bereaksi saat: tanggal penuh dipilih, pembayaran berhasil,
     check-in berhasil, mode gelap/terang diganti
   Tombol x = sembunyikan sampai browser ditutup. Tidak tampil di dashboard.
   ------------------------------------------------------------ */
(function () {
    if (document.body.classList.contains('dashboard')) return;
    if (document.querySelector('.pora')) return;   // Pora sudah ada, jangan dibuat dua kali
    try { if (sessionStorage.getItem('pora-sembunyi')) return; } catch (e) { /* abaikan */ }

    const url = p => BASE_URL + '/' + p;
    const halaman = (location.pathname.split('/').pop() || 'index.php').replace('.php', '') || 'index';
    const SAPAAN = {
        index: 'Halo, aku <b>Pora</b>! Mau bangun pagi di atas kabut Lembang? Tanya apa saja ke aku, ya.',
        reservasi: 'Klik tanggal di <b>kalender</b>: hijau masih banyak, kuning tinggal sedikit, abu-abu penuh.',
        pembayaran: 'Selesaikan pembayaran sebelum <b>waktunya habis</b>, ya. Kalau lewat, booking batal otomatis.',
        checkin: 'Masukkan <b>kode booking</b> (GLP-…) dan email atau nomor HP yang dipakai saat memesan.',
        artikel: 'Baca tips ini dulu biar liburan glamping-mu makin seru!',
        artikel_detail: 'Semoga tipsnya membantu! Kalau sudah siap, yuk <b>pesan kamar</b>.',
        profil: 'Di sini kamu bisa lihat riwayat, <b>ajukan pembatalan</b>, dan ubah data diri.',
        login: 'Masuk dulu supaya riwayat reservasimu tersimpan.',
        register: 'Daftar gratis! Password minimal 8 karakter, berisi huruf dan angka.',
    };
    const TIPS = [
        'Malam di Lembang dingin. Jangan lupa bawa <b>jaket</b> dan kaus kaki tebal!',
        'Check-in mandiri cukup pakai <b>kode booking</b>, tanpa antre di resepsionis.',
        'Bubble Dome paling seru untuk lihat <b>bintang</b> langsung dari kasur.',
        'Datang bersama keluarga? <b>Family Safari Tent</b> muat sampai 4 orang per unit.',
        'Pesan lebih awal untuk akhir pekan, tanggal kuning di kalender cepat habis!',
    ];
    const TOPIK = [
        ['harga', 'Harga kamar'], ['kosong', 'Cek tanggal kosong'], ['asuransi', 'Asuransi & refund'],
        ['checkin', 'Cara check-in'], ['lokasi', 'Lokasi & kontak'], ['tips', 'Kasih tips'],
    ];

    /* Jawaban: kata kunci -> fungsi yang mengembalikan HTML (atau Promise HTML) */
    let urutanTips = -1;
    const JAWAB = {
        harga: () => api('GET', 'kamar.php').then(function (daftar) {
            if (!daftar.length) return 'Belum ada kamar yang tersedia saat ini.';
            daftar.sort((x, y) => x.tarif_per_malam - y.tarif_per_malam);
            return 'Harga per unit per malam, sudah termasuk sarapan:<br>' +
                daftar.slice(0, 5).map(k => `• ${esc(k.nama)}: <b>${rupiah(k.tarif_per_malam)}</b>`).join('<br>') +
                `<br><a href="${url('index.php#kamar')}">Lihat semua kamar</a>`;
        }),
        kosong: () => `Buka halaman <a href="${url('reservasi.php')}">Reservasi</a>, pilih kamar, lalu lihat kalendernya. Hijau = masih banyak, kuning = tinggal sedikit, abu-abu dicoret = penuh.`,
        asuransi: () => 'Asuransi biayanya <b>10%</b> dari harga kamar. Kalau batal <b>lebih dari 3 hari</b> sebelum menginap, refund <b>100%</b>; 3 hari atau kurang, refund <b>50%</b>. Tanpa asuransi tidak ada refund.',
        batal: () => `Pembatalan diajukan dari halaman <a href="${url('profil.php')}">Profil</a> (harus login), lalu diproses staff. Statusnya bisa kamu pantau di sana.`,
        bayar: () => 'Setelah memesan, kamu punya waktu <b>30 menit</b> untuk membayar (simulasi, tanpa uang sungguhan). Lewat dari itu booking batal otomatis.',
        checkin: () => `Saat tiba, buka <a href="${url('checkin.php')}">Check-in</a>, masukkan kode booking + email/nomor HP pemesan. Kartu check-in dengan QR langsung muncul.`,
        lokasi: () => 'Glampora ada di <b>Jl. Pinus Raya No. 8, Lembang</b>. WhatsApp: <b>0812-0000-1234</b>, email: halo@glampora.test.',
        sarapan: () => 'Semua harga kamar <b>sudah termasuk sarapan</b>. Nyam!',
        akun: () => `Belum punya akun? <a href="${url('register.php')}">Daftar</a> gratis. Tanpa akun pun tetap bisa memesan, tapi riwayatnya tidak tersimpan di profil.`,
        tips: () => { urutanTips = (urutanTips + 1) % TIPS.length; return TIPS[urutanTips]; },
        halo: () => 'Halo juga! Aku Pora, si tenda kecil penjaga Glampora. Mau tanya apa?',
        makasih: () => 'Sama-sama! Semoga liburanmu menyenangkan.',
    };
    const KATA_KUNCI = [
        [/harga|tarif|biaya|murah|mahal|berapa/, 'harga'],
        [/kosong|tersedia|penuh|stok|tanggal|kalender|available/, 'kosong'],
        [/asuransi|refund|uang kembali/, 'asuransi'],
        [/batal|cancel/, 'batal'],
        [/bayar|pembayaran|transfer/, 'bayar'],
        [/check.?in|checkin|kode|qr/, 'checkin'],
        [/lokasi|alamat|dimana|di mana|kontak|wa|whatsapp|telepon|hubungi/, 'lokasi'],
        [/sarapan|makan/, 'sarapan'],
        [/akun|daftar|login|masuk|register/, 'akun'],
        [/tips|saran|bawa/, 'tips'],
        [/^(halo|hai|hi|hello|pagi|siang|sore|malam)\b/, 'halo'],
        [/makasih|terima ?kasih|thanks/, 'makasih'],
    ];

    const $pora = $(`
        <div class="pora" role="complementary" aria-label="Maskot Glampora">
            <button type="button" class="pora-tombol" aria-expanded="false" aria-controls="pora-panel" aria-label="Ngobrol dengan Pora, maskot Glampora">
                <img src="${url('assets/img/maskot.svg')}" alt="">
            </button>
            <div class="pora-gelembung" id="pora-panel">
                <button type="button" class="pora-tutup" aria-label="Sembunyikan Pora"><i class="bi bi-x" aria-hidden="true"></i></button>
                <div class="pora-obrolan" aria-live="polite"></div>
                <div class="pora-topik"></div>
                <form class="pora-tanya" autocomplete="off">
                    <label class="visually-hidden" for="pora-input">Tanya Pora</label>
                    <input id="pora-input" type="text" maxlength="80" placeholder="Tanya Pora…">
                    <button type="submit" aria-label="Kirim"><i class="bi bi-send" aria-hidden="true"></i></button>
                </form>
            </div>
        </div>`).appendTo('body');
    const $panel = $pora.find('.pora-gelembung'), $obrolan = $pora.find('.pora-obrolan');
    let timerTutup = null, sudahNgobrol = false;

    // Ganti <img> dengan SVG inline supaya mata & mulut bisa digerakkan (kalau gagal, gambar biasa tetap tampil)
    fetch(url('assets/img/maskot.svg')).then(r => r.ok ? r.text() : Promise.reject()).then(function (svg) {
        $pora.find('.pora-tombol').html(svg).find('svg').attr({ 'aria-hidden': 'true', focusable: 'false' }).find('title').remove();
    }).catch(function () { /* tetap pakai <img> */ });

    $pora.find('.pora-topik').html(TOPIK.map(t => `<button type="button" data-topik="${t[0]}">${t[1]}</button>`).join(''));

    function ekspresi(nama, lama) {       // senang | bingung | lompat | lambai
        const $t = $pora.find('.pora-tombol');
        $t.removeClass('senang bingung lompat lambai');
        void $t[0].offsetWidth;            // ulang animasi
        $t.addClass(nama);
        setTimeout(() => $t.removeClass(nama), lama || 1600);
    }

    function buka(otomatisTutup) {
        $panel.addClass('tampil');
        $pora.find('.pora-tombol').attr('aria-expanded', 'true');
        clearTimeout(timerTutup);
        if (otomatisTutup && !sudahNgobrol) timerTutup = setTimeout(tutup, 10000);
    }
    function tutup() {
        $panel.removeClass('tampil');
        $pora.find('.pora-tombol').attr('aria-expanded', 'false');
    }

    function tambahPesan(html, dari) {
        $obrolan.append(`<div class="pora-pesan ${dari === 'user' ? 'dari-user' : ''}">${html}</div>`);
        $obrolan.scrollTop($obrolan[0].scrollHeight);
    }

    /** Pora bicara: tampilkan "mengetik…" sebentar lalu jawaban (teks atau Promise). */
    function bicara(isi, otomatisTutup, ekspr) {
        buka(otomatisTutup);
        const $ketik = $('<div class="pora-pesan pora-mengetik"><span></span><span></span><span></span></div>').appendTo($obrolan);
        $obrolan.scrollTop($obrolan[0].scrollHeight);
        Promise.resolve(typeof isi === 'function' ? isi() : isi)
            .catch(() => 'Aduh, Pora gagal mengambil data. Coba lagi sebentar, ya.')
            .then(html => new Promise(ok => setTimeout(() => ok(html), 450)))
            .then(function (html) {
                $ketik.remove();
                tambahPesan(html);
                ekspresi(ekspr || 'lambai');
            });
    }

    function jawab(teks) {
        const t = teks.toLowerCase().trim();
        const cocok = KATA_KUNCI.find(k => k[0].test(t));
        if (cocok) return bicara(JAWAB[cocok[1]], false, 'senang');
        bicara('Hmm, Pora belum paham pertanyaan itu. Coba pilih salah satu topik di bawah, atau hubungi WhatsApp <b>0812-0000-1234</b>.', false, 'bingung');
    }

    // Sapaan sesuai halaman
    setTimeout(() => bicara(SAPAAN[halaman] || SAPAAN.index, true), 1200);

    $pora.on('click', '.pora-tombol', function () {
        if ($panel.hasClass('tampil')) return tutup();
        ekspresi('lompat', 600);
        sudahNgobrol = true;
        buka();
        if (!$obrolan.children().length) bicara(SAPAAN[halaman] || SAPAAN.index);
    });
    $pora.on('click', '[data-topik]', function () {
        sudahNgobrol = true;
        tambahPesan(esc($(this).text()), 'user');
        bicara(JAWAB[this.dataset.topik], false, 'senang');
    });
    $pora.on('submit', '.pora-tanya', function (e) {
        e.preventDefault();
        const $in = $('#pora-input'), teks = $in.val().trim();
        if (!teks) return;
        sudahNgobrol = true;
        tambahPesan(esc(teks), 'user');
        $in.val('');
        jawab(teks);
    });
    $pora.on('focusin mouseenter', () => { sudahNgobrol = true; clearTimeout(timerTutup); });
    $pora.on('click', '.pora-tutup', function () {
        $pora.remove();
        try { sessionStorage.setItem('pora-sembunyi', '1'); } catch (e) { /* abaikan */ }
    });
    $(document).on('keydown', e => { if (e.key === 'Escape' && $panel.hasClass('tampil')) tutup(); });

    // Mata mengikuti kursor + berkedip
    if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        $(document).on('mousemove', function (e) {
            const mata = $pora.find('.pora-bola-mata')[0];
            if (!mata) return;
            const r = $pora.find('.pora-tombol')[0].getBoundingClientRect();
            const dx = e.clientX - (r.left + r.width / 2), dy = e.clientY - (r.top + r.height * 0.45);
            const jarak = Math.hypot(dx, dy) || 1, geser = Math.min(4, jarak / 40);
            mata.style.transform = `translate(${(dx / jarak * geser).toFixed(1)}px, ${(dy / jarak * geser).toFixed(1)}px)`;
        });
        setInterval(function () {
            const $m = $pora.find('.pora-mata');
            $m.addClass('kedip');
            setTimeout(() => $m.removeClass('kedip'), 160);
        }, 4200);
    }

    // Reaksi terhadap kejadian di halaman
    $(document).on('click', '.tombol-tema', function () {
        setTimeout(() => bicara(temaSekarang() === 'dark'
            ? 'Wah, sudah malam! Saatnya lihat <b>bintang</b> dari Bubble Dome.'
            : 'Selamat pagi! Kabut Lembang paling cantik jam 6 pagi.', true, 'senang'), 150);
    });
    const amati = (sel, cek, pesan, ekspr) => {
        const el = document.querySelector(sel);
        if (!el) return;
        let terakhir = '';
        new MutationObserver(function () {
            const sekarang = el.className + el.textContent;
            if (sekarang !== terakhir && cek(el)) bicara(pesan(el), true, ekspr);
            terakhir = sekarang;
        }).observe(el, { childList: true, subtree: true, characterData: true, attributes: true });
    };
    amati('#kal-petunjuk', el => el.classList.contains('text-danger'),
        () => 'Yah, malam itu sudah <b>penuh</b>. Coba geser tanggalnya atau pilih kamar lain, ya.', 'bingung');
    amati('#wadah-pembayaran', el => !!el.querySelector('#kode-booking'),
        el => `Yeay, pembayaran berhasil! Simpan kode <b>${esc(el.querySelector('#kode-booking').textContent)}</b> untuk check-in, ya.`, 'lompat');
    amati('#hasil-checkin', el => !!el.querySelector('.kartu-checkin'),
        () => 'Selamat datang di Glampora! Kartu check-in-mu sudah siap. Selamat menikmati kabut pagi!', 'lompat');
})();