/* CHECK-IN TAMU — Penanggung jawab: FRONTEND 1 */
$(function () {
    $('#form-checkin').on('submit', function (e) {
        e.preventDefault();
        const $form = $(this);
        const $btn = $form.find('[type=submit]');
        bersihkanErrorForm($form);
        setLoading($btn, true);

        api('POST', 'checkin.php', Object.fromEntries(new FormData(this)))
            .then(function (b) {
                $('#hasil-checkin').html(`
                    <div class="card border-0 shadow-sm border-start border-4 border-success">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                                <div>
                                    <span class="badge text-bg-success mb-1">Check-in berhasil</span>
                                    <h2 class="h5 mb-0">Selamat datang, ${esc(b.nama_tamu)}</h2>
                                </div>
                                <span class="fw-bold">${esc(b.kode)}</span>
                            </div>
                            <dl class="row small mb-0">
                                <dt class="col-5 fw-normal text-secondary">Kamar</dt><dd class="col-7">${esc(b.kamar)} · ${b.jumlah_unit} unit</dd>
                                <dt class="col-5 fw-normal text-secondary">Check-in</dt><dd class="col-7">${esc(b.check_in_teks)} (mulai 14.00)</dd>
                                <dt class="col-5 fw-normal text-secondary">Check-out</dt><dd class="col-7">${esc(b.check_out_teks)} (maks. 12.00)</dd>
                                <dt class="col-5 fw-normal text-secondary">Waktu check-in</dt><dd class="col-7">${esc(b.checked_in_at)}</dd>
                            </dl>
                        </div>
                    </div>`);
                $form[0].reset();
            })
            .catch(err => tampilkanErrorForm($form, err))
            .finally(() => setLoading($btn, false));
    });
});