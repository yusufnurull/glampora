/** RIWAYAT RESERVASI & PEMBATALAN — FRONTEND 1 */
(function () {
    const container = document.getElementById('daftar-riwayat');
    const modalEl = document.getElementById('modal-batal');
    const isiModal = document.getElementById('isi-modal-batal');
    const btnKonfirmasi = document.getElementById('konfirmasi-batal');

    if (!container) return;

    const modal = modalEl && window.bootstrap ? new bootstrap.Modal(modalEl) : null;
    let targetBooking = null;

    const formatRupiah = (angka) => {
        const num = Number(angka || 0);
        return 'Rp ' + num.toLocaleString('id-ID');
    };

    const badgeStatus = (status) => {
        const map = {
            menunggu_pembayaran: ['warning', 'Menunggu Pembayaran'],
            menunggu_verifikasi: ['info', 'Menunggu Verifikasi'],
            dikonfirmasi: ['success', 'Dikonfirmasi'],
            checked_in: ['primary', 'Check-in'],
            selesai: ['secondary', 'Selesai'],
            dibatalkan: ['danger', 'Dibatalkan'],
            refund: ['dark', 'Refund']
        };
        const [warna, label] = map[status] || ['secondary', status || '-'];
        return `<span class="badge text-bg-${warna}">${esc(label)}</span>`;
    };

    const bisaDibatalkan = (status) => {
        return ['menunggu_pembayaran', 'menunggu_verifikasi', 'dikonfirmasi'].includes(status);
    };

    const renderRiwayat = (items) => {
        if (!Array.isArray(items) || items.length === 0) {
            container.innerHTML = `
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center py-5">
                        <p class="text-secondary mb-3">Belum ada riwayat reservasi.</p>
                        <a href="${BASE_URL}/reservasi.php" class="btn btn-primary btn-sm">Buat Reservasi</a>
                    </div>
                </div>`;
            return;
        }

        container.innerHTML = items.map((item) => {
            const kode = item.kode_booking || item.kode || `#${item.id}`;
            const unit = item.nama_kamar || item.nama_unit || item.unit || 'Unit Glamping';
            const checkin = item.tanggal_checkin || item.checkin || '-';
            const checkout = item.tanggal_checkout || item.checkout || '-';
            const total = formatRupiah(item.total_bayar ?? item.total_harga ?? 0);
            const status = item.status || '';
            const id = item.id ?? '';

            const aksi = bisaDibatalkan(status)
                ? `<button type="button" class="btn btn-outline-danger btn-sm btn-batal"
                        data-id="${esc(id)}"
                        data-kode="${esc(kode)}"
                        data-unit="${esc(unit)}">
                        Batalkan
                   </button>`
                : '';

            return `
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <div>
                                <div class="fw-semibold">${esc(kode)} — ${esc(unit)}</div>
                                <div class="small text-secondary">${esc(checkin)} s.d. ${esc(checkout)}</div>
                            </div>
                            ${badgeStatus(status)}
                        </div>
                        <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                            <div class="fw-semibold">${esc(total)}</div>
                            <div>${aksi}</div>
                        </div>
                    </div>
                </div>`;
        }).join('');
    };

    const muatRiwayat = async () => {
        container.innerHTML = `
            <div class="text-center py-5">
                <span class="spinner-border" aria-hidden="true"></span>
                <span class="visually-hidden">Memuat</span>
            </div>`;

        try {
            const res = await fetch(`${BASE_URL}/api/bookings.php`, {
                credentials: 'same-origin'
            });
            const data = await res.json();

            if (!res.ok || data.success === false) {
                throw new Error(data.message || 'Gagal memuat riwayat reservasi.');
            }

            const list = Array.isArray(data.data) ? data.data : (Array.isArray(data.bookings) ? data.bookings : []);
            renderRiwayat(list);
        } catch (err) {
            container.innerHTML = `
                <div class="alert alert-danger" role="alert">
                    ${esc(err.message || 'Terjadi kesalahan saat memuat data.')}
                </div>`;
        }
    };

    container.addEventListener('click', (e) => {
        const btn = e.target.closest('.btn-batal');
        if (!btn) return;

        targetBooking = {
            id: btn.dataset.id,
            kode: btn.dataset.kode,
            unit: btn.dataset.unit
        };

        if (isiModal) {
            isiModal.innerHTML = `Yakin ingin membatalkan reservasi <strong>${esc(targetBooking.kode)}</strong> (${esc(targetBooking.unit)})?`;
        }
        if (modal) modal.show();
    });

    if (btnKonfirmasi) {
        btnKonfirmasi.addEventListener('click', async () => {
            if (!targetBooking || !targetBooking.id) return;

            btnKonfirmasi.disabled = true;
            const teksAwal = btnKonfirmasi.textContent;
            btnKonfirmasi.textContent = 'Memproses...';

            try {
                const res = await fetch(`${BASE_URL}/api/cancel.php`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    credentials: 'same-origin',
                    body: JSON.stringify({
                        id: targetBooking.id,
                        booking_id: targetBooking.id
                    })
                });
                const data = await res.json();

                if (!res.ok || data.success === false) {
                    throw new Error(data.message || 'Gagal membatalkan reservasi.');
                }

                if (modal) modal.hide();
                targetBooking = null;
                await muatRiwayat();
            } catch (err) {
                if (isiModal) {
                    isiModal.innerHTML = `<div class="alert alert-danger mb-0">${esc(err.message || 'Gagal membatalkan.')}</div>`;
                }
            } finally {
                btnKonfirmasi.disabled = false;
                btnKonfirmasi.textContent = teksAwal;
            }
        });
    }

    muatRiwayat();
})();