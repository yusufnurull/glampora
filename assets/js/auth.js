/* LOGIN & REGISTER — Penanggung jawab: FRONTEND 1 */
$(function () {
    $('#form-login').on('submit', function (e) {
        e.preventDefault();
        const $form = $(this);
        const $btn = $form.find('[type=submit]');
        bersihkanErrorForm($form);
        setLoading($btn, true);

        api('POST', 'auth.php?aksi=login', Object.fromEntries(new FormData(this)))
            .then(res => { window.location.href = res.redirect; })
            .catch(err => { tampilkanErrorForm($form, err); setLoading($btn, false); });
    });

    $('#form-register').on('submit', function (e) {
        e.preventDefault();
        const $form = $(this);
        const $btn = $form.find('[type=submit]');
        const data = Object.fromEntries(new FormData(this));
        bersihkanErrorForm($form);

        // Validasi sederhana di sisi klien (server tetap memvalidasi ulang)
        if (data.password !== data.password2) {
            return tampilkanErrorForm($form, { message: 'Password tidak sama.', errors: { password2: 'Password tidak sama.' } });
        }
        delete data.password2;

        setLoading($btn, true);
        api('POST', 'auth.php?aksi=register', data)
            .then(res => { window.location.href = res.redirect; })
            .catch(err => { tampilkanErrorForm($form, err); setLoading($btn, false); });
    });
});
