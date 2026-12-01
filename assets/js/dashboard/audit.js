/* CATATAN TINDAKAN STAFF — Penanggung jawab: FRONTEND 2 */
let staffSudahDimuat = false;

const LABEL_AKSI = {
    KAMAR_TAMBAH: 'Menambah kamar', KAMAR_UBAH: 'Mengubah kamar', KAMAR_HAPUS: 'Menghapus kamar', KAMAR_NONAKTIF: 'Menonaktifkan kamar',
    KATEGORI_TAMBAH: 'Menambah kategori', KATEGORI_UBAH: 'Mengubah kategori', KATEGORI_HAPUS: 'Menghapus kategori',
    ARTIKEL_TAMBAH: 'Menambah artikel', ARTIKEL_UBAH: 'Mengubah artikel', ARTIKEL_HAPUS: 'Menghapus artikel',
    PEMBATALAN_TERIMA: 'Menyetujui pembatalan', PEMBATALAN_TOLAK: 'Menolak pembatalan',
    AKUN_TAMBAH: 'Menambah akun', AKUN_UBAH: 'Mengubah akun',
};

function formatDetail(detail) {
    if (!detail) return '–';
    return Object.entries(detail).map(([k, v]) => {
        const nilai = Array.isArray(v) ? `${v[0]} → ${v[1]}` : (typeof v === 'number' && k.includes('jumlah') ? rupiah(v) : v);
        return `<span class="text-secondary">${esc(k)}:</span> ${esc(nilai)}`;
    }).join('<br>');
}

function muatAudit(halaman = 1) {
    const filter = Object.fromEntries(new FormData($('#filter-audit')[0]));
    filter.halaman = halaman;
    $('#tabel-audit').html(barisInfo(5, 'Memuat...'));
    api('GET', 'audit.php', filter).then(function (d) {
        if (!staffSudahDimuat) {
            $('#f-staff').append(d.staff.map(s => `<option value="${s.id}">${esc(s.nama)} (${s.role})</option>`).join(''));
            staffSudahDimuat = true;
        }
        $('#tabel-audit').html(d.log.length ? d.log.map(l => `
            <tr>
                <td>${esc(l.waktu)}</td>
                <td>${esc(l.nama)} <span class="badge text-bg-light">${esc(l.role || '')}</span></td>
                <td>${esc(LABEL_AKSI[l.aksi] || l.aksi)}</td>
                <td><code>${esc(l.entitas)}${l.entitas_id ? ' #' + l.entitas_id : ''}</code></td>
                <td class="wrap small">${formatDetail(l.detail)}</td>
            </tr>`).join('') : barisInfo(5, 'Belum ada catatan.'));
        $('#info-audit').text(d.total + ' catatan');
        renderPaginasi($('#paginasi-audit'), d.halaman, d.jumlah_halaman, muatAudit);
    }).catch(err => $('#tabel-audit').html(barisInfo(5, err.message)));
}

$(function () {
    muatAudit();
    $('#filter-audit').on('submit', function (e) { e.preventDefault(); muatAudit(1); });
});
