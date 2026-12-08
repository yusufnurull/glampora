# Dokumentasi Glampora — Aplikasi Manajemen Reservasi Glamping

## 1. Cover

| | |
|---|---|
| **Nama produk** | Glampora |
| **Jenis aplikasi** | Web aplikasi full-stack (Pengunjung, User, Staff, Admin) |
| **Fokus** | Kelas B — Penyedia wisata glamping |
| **URL web live** | https://ISI-URL-HOSTING.rf.gd *(ganti setelah deploy)* |
| **Repository** | https://github.com/yusufnurull/glampora |
| **Branch yang dinilai** | `main` (hasil merge dari `develop`) |

| Peran | Nama | NIM |
|---|---|---|
| Backend 1 | Yusuf Nurul Huda | K3524038 |
| Backend 2 | Muhammad Rafli Rafsanjani | K3524030 |
| Frontend 1 | Atikah Salsabila | K3524008 |
| Frontend 2 | Nadhira Zulsyifa S | K3524082 |

---

## 2. Deskripsi Produk

Glampora adalah aplikasi reservasi glamping di Lembang. Pengunjung bisa melihat pilihan kamar (tenda safari, bubble dome, kabin hutan), memesan untuk rentang tanggal tertentu, membayar secara simulasi, melakukan check-in mandiri dengan kode booking, dan mengajukan pembatalan. Staff mengelola kamar, artikel, dan pembatalan. Admin memiliki semua akses staff ditambah manajemen akun dan catatan tindakan staff.

**Fitur utama per peran:**

| Peran | Fitur |
|---|---|
| Pengunjung (tanpa login) | Beranda (ringkasan, pilihan kamar, cara reservasi, kontak), reservasi + pembayaran dummy, check-in, artikel |
| User (login) | Semua fitur pengunjung + riwayat reservasi, ajukan pembatalan & lihat statusnya, edit profil, ganti password |
| Staff | Dashboard (check-in hari ini, unit terisi, pembatalan menunggu, pendapatan dummy, grafik, tabel transaksi), proses pembatalan, CRUD jenis kamar & kategori, CRUD artikel |
| Admin | Semua fitur staff + manajemen akun (admin/staff/user) + catatan tindakan staff (audit log) |

**Aturan khusus glamping (asuransi):**

| Kondisi | Refund |
|---|---|
| Pakai asuransi, pembatalan diajukan **lebih dari 3 hari** sebelum check-in | 100% harga kamar |
| Pakai asuransi, pembatalan diajukan **3 hari atau kurang** sebelum check-in | 50% harga kamar |
| Tanpa asuransi | 0% |

Biaya asuransi 10% dari harga kamar dan tidak ikut dikembalikan. Rincian lengkap aturan bisnis ada di [proses-bisnis.md](proses-bisnis.md).

---

## 3. Jobdesk Anggota

Pembagian dibuat seimbang: tiap anggota memegang satu bagian utuh dari backend atau frontend, dan setiap fitur dikerjakan berpasangan (backend menyiapkan API, frontend memakainya).

### Backend 1 — Yusuf Nurul Huda
- Struktur repo, aturan Git, dan konfigurasi (`config/`, `.gitignore`, `README.md`)
- Desain database & ERD (`database/glampora.sql`, `docs/erd.md`), seed akun demo & data contoh (`database/seed.php`)
- Inti backend: koneksi, session, helper, format response, proteksi rute (`includes/bootstrap.php`, `helpers.php`, `response.php`, `auth.php`, `audit.php`)
- API: auth (register/login/logout), kategori, jenis kamar (termasuk upload foto), artikel, profil, manajemen akun, audit log, statistik dashboard
- Kontrak API Backend 1 (`docs/api.md`) dan deploy ke hosting (`docs/deploy.md`)

### Backend 2 — Muhammad Rafli Rafsanjani
- Proses bisnis reservasi, pembayaran, check-in, pembatalan & asuransi (`docs/proses-bisnis.md`)
- Logika inti: cek tanggal, hitung harga, hitung sisa stok per rentang tanggal, kode booking, perubahan status otomatis (`includes/booking.php`), perhitungan refund (`includes/refund.php`)
- API: ketersediaan kamar, booking (dengan transaksi + penguncian baris agar stok tidak dobel), pembayaran dummy, check-in, pengajuan & pemrosesan pembatalan
- Dokumentasi API Backend 2 (`docs/api-backend2.md`), koleksi Postman, unit test aturan bisnis (`tests/test_aturan_bisnis.php`), test case (`docs/test-case.md`), koordinasi QA

### Frontend 1 — Atikah Salsabila
- Halaman pengunjung & user: beranda, login, register, reservasi, pembayaran, check-in (kartu + QR dummy + checklist serah terima), daftar & detail artikel, profil (riwayat, pembatalan, edit data)
- JavaScript halaman: `beranda.js`, `auth.js`, `reservasi.js`, `pembayaran.js`, `checkin.js`, `artikel.js`, `profil.js`

### Frontend 2 — Nadhira Zulsyifa S
- Komponen bersama: header, footer, layout dashboard, halaman 403, `assets/css/style.css`, `assets/js/app.js` (fungsi `api()`, format rupiah, toast, badge status, pagination, tabel responsif)
- Dashboard staff & admin: ringkasan + grafik (Chart.js), pembatalan, jenis kamar & kategori, artikel, akun, audit log
- Tampilan responsif desktop & mobile

---

## 4. Stack Teknologi

| Bagian | Teknologi | Alasan dipilih |
|---|---|---|
| Backend | PHP 8 native + mysqli (prepared statement) | Sesuai materi praktikum (modul 1–11), tanpa framework sehingga alur request mudah dijelaskan |
| Database | MySQL / MariaDB (phpMyAdmin) | Mendukung transaksi & penguncian baris (`SELECT … FOR UPDATE`) untuk mencegah stok dobel |
| Frontend | HTML + Bootstrap 5.3 + Bootstrap Icons | Komponen siap pakai dan responsif |
| Interaksi | jQuery 3.7 AJAX + REST API JSON | Halaman tidak reload, backend & frontend bisa dikerjakan terpisah lewat kontrak API |
| Grafik | Chart.js 4.4 | Grafik penyewaan, pembatalan, dan okupansi |
| QR dummy | qrcodejs 1.0 | Kartu check-in |
| Pengujian | Postman, unit test PHP, uji manual per test case | |
| Kolaborasi | Git + GitHub (branch `main`, `develop`, `feature/*`, Pull Request) | |
| Deploy | Shared hosting PHP + MySQL (InfinityFree) | Gratis, mendukung PHP 8, MySQL, phpMyAdmin, `.htaccess`, SSL |

### Arsitektur

```mermaid
flowchart LR
    B["Browser<br/>(HTML + Bootstrap + jQuery)"] -- "AJAX JSON" --> A["api/*.php<br/>(REST API)"]
    B -- "buka halaman" --> P["*.php & dashboard/*.php<br/>(tampilan)"]
    P --> I["includes/<br/>bootstrap, auth, helpers,<br/>booking, refund"]
    A --> I
    I -- "mysqli prepared statement" --> D[("MySQL<br/>glampora")]
```

### Keamanan

- Password disimpan dengan `password_hash()` dan dicek dengan `password_verify()`
- Semua query yang memakai input memakai prepared statement
- Semua output ke HTML di-escape (`e()` di PHP, `esc()` di JavaScript)
- Proteksi rute: `cek_login()` dan `cek_role()` di halaman, `api_butuh_role()` di API; user biasa yang membuka dashboard mendapat halaman 403
- Cookie session `httponly` + `samesite=Lax`, ID session diganti saat login
- Request pengubah data wajib header `X-Requested-With` (proteksi CSRF dasar)
- Batas percobaan login (5 kali gagal → tunggu 5 menit) dan check-in (10 kali per 10 menit)
- Validasi input di backend (format email, password minimal 8 karakter berisi huruf & angka, tanggal, jumlah unit, tipe & ukuran file upload)
- `.htaccess` memblokir akses langsung ke `config/`, `includes/`, `tests/`, dan file PHP di `assets/uploads/`

### Penggunaan AI

| Anggota | AI yang dipakai | Dipakai untuk | Cara memastikan hasilnya benar |
|---|---|---|---|
| Backend 1 | *(isi)* | *(isi)* | *(isi)* |
| Backend 2 | Claude (Anthropic) | Menyusun rancangan logika stok & refund, contoh kode endpoint, mencari bug, menyusun dokumentasi & test case | Kode dibaca ulang dan disesuaikan dengan modul praktikum, diuji dengan unit test (15 kasus), Postman, dan uji manual sesuai `test-case.md` |
| Frontend 1 | *(isi)* | *(isi)* | *(isi)* |
| Frontend 2 | *(isi)* | *(isi)* | *(isi)* |

Prinsip tim: AI dipakai sebagai alat bantu, bukan pengganti pemahaman. Setiap kode dari AI harus dipahami oleh anggota yang memakainya, mengikuti aturan repo (prepared statement, format response, penamaan), dan lolos pengujian sebelum di-merge.

---

## 5. Diagram

### Use Case

```mermaid
flowchart LR
    PG(["Pengunjung"])
    US(["User"])
    ST(["Staff"])
    AD(["Admin"])

    subgraph Glampora
        UC1["Lihat beranda, kamar & artikel"]
        UC2["Reservasi + pilih asuransi"]
        UC3["Bayar (simulasi)"]
        UC4["Check-in + kartu QR"]
        UC5["Register / login"]
        UC6["Lihat riwayat & edit profil"]
        UC7["Ajukan pembatalan"]
        UC8["Lihat dashboard & grafik"]
        UC9["Terima / tolak pembatalan"]
        UC10["CRUD kamar, kategori, stok, tarif"]
        UC11["CRUD artikel"]
        UC12["Kelola akun admin / staff / user"]
        UC13["Lihat catatan tindakan staff"]
    end

    PG --- UC1 & UC2 & UC3 & UC4 & UC5
    US --- UC6 & UC7
    ST --- UC8 & UC9 & UC10 & UC11
    AD --- UC12 & UC13
    US -. "mewarisi" .-> PG
    AD -. "mewarisi" .-> ST
```

### Flowchart Reservasi & Pembayaran

```mermaid
flowchart TD
    A([Mulai]) --> B[Pilih kamar, tanggal check-in & check-out, jumlah unit, asuransi]
    B --> C{Tanggal valid?<br/>tidak lewat, maks 14 malam}
    C -- Tidak --> B
    C -- Ya --> D[Cek sisa unit di setiap malam pada rentang tanggal]
    D --> E{Unit cukup?}
    E -- Tidak --> F[Tampilkan 'kamar penuh'] --> B
    E -- Ya --> G[Isi data kontak tamu]
    G --> H[Simpan booking dalam transaksi<br/>stok dikunci, dicek ulang]
    H --> I{Masih cukup?}
    I -- Tidak --> F
    I -- Ya --> J[Status PENDING_PAYMENT<br/>kode GLP-XXXXXX, batas bayar 30 menit]
    J --> K{Dibayar dalam 30 menit?}
    K -- Tidak --> L[Status CANCELLED, stok kembali] --> Z([Selesai])
    K -- Ya --> M[Status CONFIRMED<br/>tampilkan kode booking] --> Z
```

### Flowchart Check-in

```mermaid
flowchart TD
    A([Mulai]) --> B[Masukkan kode booking + email atau nomor HP]
    B --> C{Kode ditemukan dan<br/>kontak cocok?}
    C -- Tidak --> D[Tampilkan 'data tidak cocok'] --> B
    C -- Ya --> E{Status booking?}
    E -- PENDING_PAYMENT / CANCELLED --> F[Tolak: belum dibayar / dibatalkan] --> Z([Selesai])
    E -- CHECKED_IN --> G[Info: sudah check-in<br/>tampilkan ulang kartu]
    E -- CONFIRMED --> H{Hari ini = tanggal check-in?}
    H -- Belum --> I[Info: belum waktunya<br/>tampilkan kartu]
    H -- Ya --> J[Status CHECKED_IN, catat waktu]
    J --> K[Tampilkan kartu check-in:<br/>QR dummy + checklist serah terima kamar]
    G --> Z
    I --> Z
    K --> Z
```

### Flowchart Pembatalan & Refund

```mermaid
flowchart TD
    A([User buka Profil]) --> B[Pilih booking CONFIRMED<br/>yang belum lewat tanggal check-in]
    B --> C[Isi alasan pembatalan]
    C --> D[Pengajuan tersimpan: PENDING]
    D --> E[Staff membuka menu Pembatalan]
    E --> F{Keputusan staff}
    F -- Tolak --> G[REJECTED + catatan staff<br/>booking tetap CONFIRMED]
    F -- Terima --> H{Pakai asuransi?}
    H -- Tidak --> I[Refund 0%]
    H -- Ya --> J{Diajukan lebih dari<br/>3 hari sebelum check-in?}
    J -- Ya --> K[Refund 100%]
    J -- Tidak --> L[Refund 50%]
    I --> M[APPROVED, booking CANCELLED,<br/>stok dilepas, catatan refund disimpan]
    K --> M
    L --> M
    M --> N[Tindakan staff dicatat di audit log]
    G --> N
    N --> O([Status terlihat di Profil user])
```

Diagram status booking dan status pembatalan ada di [proses-bisnis.md](proses-bisnis.md).

---

## 6. Database (ERD & Struktur Tabel)

![ERD Glampora](diagram/ERD%20glampora.drawio%20(1).png)

Database terdiri dari 8 tabel: `users`, `categories`, `room_types`, `bookings`, `payments`, `cancellations`, `articles`, `audit_logs`. ERD dalam format Mermaid beserta penjelasan setiap kolom ada di [erd.md](erd.md). Skema lengkap: `database/glampora.sql`.

**Aturan pengelolaan database:**
- Nama tabel & kolom `snake_case`, nilai status HURUF_BESAR
- Relasi memakai foreign key; data yang masih dipakai booking tidak bisa dihapus (kamar dinonaktifkan saja)
- Stok tidak disimpan sebagai angka yang dikurangi, tetapi dihitung dari booking aktif per malam, sehingga stok otomatis kembali saat booking dibatalkan atau kedaluwarsa
- Pembuatan booking dan pemrosesan pembatalan memakai transaksi

---

## 7. Daftar Endpoint API

| File | Method | Fungsi | Akses |
|---|---|---|---|
| `api/auth.php` | POST | Register, login, logout | Publik |
| `api/profil.php` | GET, PUT, POST | Lihat & ubah profil, ganti password | User login |
| `api/kategori.php` | GET, POST, PUT, DELETE | Kategori kamar | GET publik, ubah: Staff/Admin |
| `api/kamar.php` | GET, POST, DELETE | Jenis kamar + foto | GET publik, ubah: Staff/Admin |
| `api/artikel.php` | GET, POST, DELETE | Artikel + cover | GET publik, ubah: Staff/Admin |
| `api/akun.php` | GET, POST, PUT | Manajemen akun (tambah, ubah, aktif/nonaktif) | Admin |
| `api/audit.php` | GET | Catatan tindakan staff | Admin |
| `api/statistik.php` | GET | Angka & data grafik dashboard | Staff/Admin |
| `api/availability.php` | GET | Cek sisa unit & rincian harga | Publik |
| `api/bookings.php` | GET, POST | Buat booking, detail, riwayat user, tabel transaksi | Publik / User / Staff |
| `api/payments.php` | POST | Pembayaran dummy | Pemilik booking |
| `api/checkin.php` | POST | Verifikasi & check-in | Publik (kode + kontak) |
| `api/cancellations.php` | GET, POST, PUT | Ajukan, lihat, terima/tolak pembatalan | User / Staff/Admin |

Detail request & response: [api.md](api.md) (Backend 1) dan [api-backend2.md](api-backend2.md) (Backend 2). Koleksi Postman: `glampora_backend2.postman_collection.json`.

Catatan: hosting gratis hanya mengizinkan GET dan POST, sehingga `app.js` mengirim PUT/DELETE sebagai POST dengan header `X-HTTP-Method-Override`, lalu `api_mulai()` membacanya kembali sebagai PUT/DELETE.

---

## 8. Panduan Instalasi

**Lokal (XAMPP):** lihat langkah lengkap di [README.md](../README.md#setup-lokal-xampp).

**Hosting:** lihat [deploy.md](deploy.md). Ringkasnya:
1. Buat database di control panel hosting, impor `database/glampora.sql` lewat phpMyAdmin
2. Upload isi repo ke `htdocs` (tanpa `tests/`, `latihan/`, `docs/`)
3. Buat `config/koneksi.php` berisi data database hosting, `BASE_URL` = `''`, `APP_DEBUG` = `false`
4. Buka `/database/seed.php` sekali, lalu hapus file tersebut dari hosting
5. Aktifkan SSL (HTTPS)

---

## 9. Akun Demo

| Role | Email | Password |
|---|---|---|
| Admin | admin@demo.test | Admin#2026 |
| Staff | staff@demo.test | Staff#2026 |
| User | user@demo.test | User#2026 |

Seed juga membuat contoh booking, termasuk satu booking dengan check-in **hari ini** (kontak `user@demo.test`) untuk demo check-in. Kodenya tampil di riwayat Profil user demo.

---

## 10. Screenshot

Simpan gambar di folder `docs/screenshot/`.

| Halaman | Desktop | Mobile |
|---|---|---|
| Beranda | ![](screenshot/beranda.png) | ![](screenshot/hp-beranda.png) |
| Reservasi | ![](screenshot/reservasi.png) | ![](screenshot/hp-reservasi.png) |
| Pembayaran | ![](screenshot/pembayaran.png) | |
| Check-in (kartu QR + checklist) | ![](screenshot/checkin.png) | ![](screenshot/hp-checkin.png) |
| Artikel | ![](screenshot/artikel.png) | |
| Profil (riwayat & pembatalan) | ![](screenshot/profil.png) | ![](screenshot/hp-profil.png) |
| Dashboard ringkasan + grafik | ![](screenshot/dashboard.png) | ![](screenshot/hp-dashboard.png) |
| Dashboard pembatalan | ![](screenshot/dashboard-pembatalan.png) | |
| Dashboard jenis kamar | ![](screenshot/dashboard-kamar.png) | |
| Dashboard artikel | ![](screenshot/dashboard-artikel.png) | |
| Dashboard akun (admin) | ![](screenshot/dashboard-akun.png) | |
| Catatan tindakan (admin) | ![](screenshot/dashboard-audit.png) | |
| Halaman 403 (user membuka dashboard) | ![](screenshot/403.png) | |

---

## 11. Pengujian

1. **Unit test aturan bisnis** (tanpa database): `php tests/test_aturan_bisnis.php` → 15 kasus (tanggal, harga, asuransi, refund, kode booking, nomor HP)
2. **Postman**: koleksi `docs/glampora_backend2.postman_collection.json` (jalankan di localhost)
3. **Test case manual**: [test-case.md](test-case.md) — mencakup reservasi, stok, pembayaran, check-in, pembatalan, hak akses, CRUD, dan tampilan mobile

---

## 12. Git & Alur Kerja

- Branch `main` = versi final yang di-deploy dan dinilai; `develop` = gabungan kerja; `feature/<peran>-<fitur>` dan `fix/<peran>-<masalah>` untuk kerja harian
- Setiap fitur masuk ke `develop` lewat Pull Request dengan minimal 1 reviewer
- Format commit: `<tipe>(<lingkup>): <ringkasan>`, contoh `feat(booking): cek stok per rentang tanggal`
- Aturan lengkap: [README.md](../README.md#aturan-git)