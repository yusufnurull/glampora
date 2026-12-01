/* DASHBOARD RINGKASAN — Penanggung jawab: FRONTEND 2 */
let grafikSewa = null;
let grafikOkupansi = null;
let halamanTransaksi = 1;

function muatStatistik() {
    api('GET', 'statistik.php', { periode: $('#periode').val() }).then(function (d) {
        $('#stat-booking_hari_ini').text(d.ringkasan.booking_hari_ini);
        $('#stat-tamu_menginap').text(d.ringkasan.tamu_menginap);
        $('#stat-pembatalan_menunggu').text(d.ringkasan.pembatalan_menunggu);
        $('#stat-pendapatan_bulan_ini').text(rupiah(d.ringkasan.pendapatan_bulan_ini));

        if (grafikSewa) grafikSewa.destroy();
        grafikSewa = new Chart($('#grafik-sewa'), {
            type: 'line',
            data: {
                labels: d.grafik.label,
                datasets: [
                    { label: 'Penyewaan', data: d.grafik.penyewaan, borderColor: '#2f6b4f', backgroundColor: 'rgba(47,107,79,.12)', fill: true, tension: .3 },
                    { label: 'Pembatalan', data: d.grafik.pembatalan, borderColor: '#c0392b', backgroundColor: '#c0392b', tension: .3 },
                ],
            },
            options: { maintainAspectRatio: false, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } },
        });

        if (grafikOkupansi) grafikOkupansi.destroy();
        grafikOkupansi = new Chart($('#grafik-okupansi'), {
            type: 'bar',
            data: {
                labels: d.okupansi.map(o => o.kamar),
                datasets: [{ label: 'Okupansi (%)', data: d.okupansi.map(o => o.persen), backgroundColor: '#d98e3a' }],
            },
            options: {
                indexAxis: 'y', maintainAspectRatio: false,
                plugins: { legend: { display: false }, tooltip: { callbacks: { label: c => c.raw + '%' } } },
                scales: { x: { beginAtZero: true, max: 100, ticks: { callback: v => v + '%' } } },
            },
        });
    }).catch(err => toast(err.message, 'danger'));
}

function muatTransaksi(halaman = 1) {
    halamanTransaksi = halaman;
    const filter = Object.fromEntries(new FormData($('#filter-transaksi')[0]));
    filter.halaman = halaman;
    $('#tabel-transaksi').html(barisInfo(8, 'Memuat...'));
    api('GET', 'bookings.php', filter).then(function (d) {
        if (!d.booking.length) {
            $('#tabel-transaksi').html(barisInfo(8, 'Tidak ada transaksi.'));
        } else {
            $('#tabel-transaksi').html(d.booking.map(b => `
                <tr>
                    <td class="fw-semibold">${esc(b.kode)}</td>
                    <td>${esc(b.nama_tamu)}<div class="small text-secondary">${esc(b.email_tamu)}</div></td>
                    <td>${esc(b.kamar)}</td>
                    <td>${esc(b.check_in_teks)} – ${esc(b.check_out_teks)}<div class="small text-secondary">${b.malam} malam</div></td>
                    <td>${b.jumlah_unit}</td>
                    <td>${b.dengan_asuransi ? '<i class="bi bi-shield-check text-success" title="Ya"></i><span class="visually-hidden">Ya</span>' : '–'}</td>
                    <td class="text-end">${rupiah(b.total)}</td>
                    <td>${badgeStatus(b.status)}${b.pembatalan ? '<div class="small mt-1">Batal: ' + badgeStatus(b.pembatalan.status) + '</div>' : ''}</td>
                </tr>`).join(''));
        }
        $('#info-transaksi').text(d.total + ' transaksi');
        renderPaginasi($('#paginasi-transaksi'), d.halaman, d.jumlah_halaman, muatTransaksi);
    }).catch(err => $('#tabel-transaksi').html(barisInfo(8, err.message)));
}

$(function () {
    muatStatistik();
    muatTransaksi();
    $('#periode').on('change', muatStatistik);
    $('#filter-transaksi').on('submit', function (e) {
        e.preventDefault();
        muatTransaksi(1);
    });
});
