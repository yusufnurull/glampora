# Deploy Glampora ke Hosting

Panduan ini memakai branch `develop` untuk staging dan `main` untuk production. Gunakan hosting yang mendukung PHP 8.x, MySQL/MariaDB, dan `.htaccess`. Aktifkan HTTPS, terutama untuk production.

## 1. Siapkan hosting dan database

1. Buat website dan database dari control panel hosting.
2. Catat host, nama database, username, dan password yang diberikan hosting.
3. Buat database dengan charset `utf8mb4`, lalu impor `database/glampora.sql` melalui phpMyAdmin.

## 2. Buat arsip dari Git

Pastikan perubahan yang akan dideploy sudah masuk ke branch yang disetujui. Dari PowerShell pada folder repository:

```powershell
git switch develop
git pull --ff-only
git archive --format=zip --output=..\glampora-deploy.zip HEAD -- . ':(exclude)config/koneksi.php'
```

Untuk production, gunakan `main` sebagai pengganti `develop`. Pengecualian `config/koneksi.php` wajib dipertahankan: file tersebut berisi konfigurasi lokal dan tidak boleh masuk paket deploy. Arsip Git hanya menyertakan file yang dilacak; folder `_panduan/` dan upload lokal yang tidak dilacak tidak ikut. Periksa isi arsip sebelum mengunggahnya.

## 3. Unggah file aplikasi

1. Unggah `glampora-deploy.zip` ke folder web hosting, biasanya `htdocs` atau `public_html`.
2. Ekstrak arsip sehingga `index.php` berada langsung di folder web yang dipakai domain.
3. Pastikan `assets/uploads/` tersedia dan `.htaccess` di dalamnya tetap terpasang.

## 4. Atur koneksi database

Di server, salin `config/koneksi.example.php` menjadi `config/koneksi.php`. Sesuaikan:

- `$DB_HOST`, `$DB_USER`, `$DB_PASS`, dan `$DB_NAME` dengan kredensial hosting.
- `BASE_URL` menjadi `''` jika aplikasi berada di root domain, atau path subfolder (misalnya `'/glampora'`).
- `APP_DEBUG` menjadi `false` di production agar detail error tidak ditampilkan.

`config/koneksi.php` berisi kredensial dan tidak boleh di-commit atau dibagikan. Folder `config/` dilindungi `.htaccess`; jangan menghapus atau melemahkan perlindungan tersebut.

## 5. Isi data awal dan verifikasi

1. Buka `https://<domain>/database/seed.php` satu kali pada database baru. Seed akan ditolak jika tabel akun sudah berisi data.
2. Setelah seed berhasil, hapus `database/seed.php` dari server.
3. Login menggunakan akun demo admin, staff, dan user; verifikasi halaman sesuai role.
4. Pastikan akses langsung ke `config/koneksi.php` dan `database/glampora.sql` menghasilkan 403/404.
5. Uji dashboard dan API dari browser. Beberapa hosting gratis menerapkan proteksi anti-bot atau cache yang dapat memengaruhi request API.

## Pembaruan aplikasi

Buat arsip baru dari branch yang sudah disetujui dan unggah file aplikasi tanpa menimpa `config/koneksi.php` maupun isi `assets/uploads/`. Sebelum perubahan skema database, buat backup dan siapkan langkah migrasi yang sesuai. Jangan impor ulang skema yang menghapus tabel pada database production yang sudah berisi data.

## Catatan keamanan

- Production wajib memakai HTTPS dan `APP_DEBUG = false`.
- Hapus `database/seed.php` setelah penggunaan awal.
- Jangan mengunggah `.env`, backup database, file kredensial, atau isi `_panduan/`.
- Pertahankan semua file `.htaccess` yang disediakan proyek.
