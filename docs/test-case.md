# Test Case — Reservasi, Check-in & Pembatalan

Penanggung jawab: Backend 2. Isi kolom "Hasil aktual" dan "Status" saat testing (Minggu 5 & 6).

| ID    | Skenario                        | Langkah                                         | Hasil yang diharapkan                         | Hasil aktual | Status |
| ----- | ------------------------------- | ----------------------------------------------- | --------------------------------------------- | ------------ | ------ |
| TC-01 | Tanggal check-in sudah lewat    | Pesan dengan check-in kemarin                   | Ditolak: "tidak boleh sebelum hari ini"       |              |        |
| TC-02 | Check-out sebelum check-in      | Isi check-out lebih awal                        | Ditolak                                       |              |        |
| TC-03 | Stok habis                      | Forest Cabin (stok 2), pesan 3x di tanggal sama | Pesanan ke-3 ditolak "kamar sudah penuh"      |              |        |
| TC-04 | Check-out bertemu check-in      | Booking A 10–12, booking B 12–14                | Keduanya boleh                                |              |        |
| TC-05 | Bayar dua kali                  | Bayar booking yang sudah CONFIRMED              | Ditolak "sudah dibayar"                       |              |        |
| TC-06 | Lewat batas bayar               | Bayar setelah 30 menit                          | Ditolak, booking jadi CANCELLED, stok kembali |              |        |
| TC-07 | Check-in kontak salah           | Kode benar, email salah                         | Ditolak "tidak cocok"                         |              |        |
| TC-08 | Check-in dengan nomor HP        | Isi +62 812-3456-7899 untuk 081234567899        | Diterima                                      |              |        |
| TC-09 | Check-in belum dibayar          | Kode booking PENDING_PAYMENT                    | Ditolak "belum dibayar"                       |              |        |
| TC-10 | Batal H-4 dengan asuransi       | Ajukan 4 hari sebelum check-in, staff terima    | Refund 100%                                   |              |        |
| TC-11 | Batal H-3 dengan asuransi       | Ajukan 3 hari sebelum check-in                  | Refund 50%                                    |              |        |
| TC-12 | Batal tanpa asuransi            | Ajukan pembatalan                               | Refund 0%                                     |              |        |
| TC-13 | Ajukan pembatalan dua kali      | Ajukan lagi untuk booking yang sama             | Ditolak                                       |              |        |
| TC-14 | Stok kembali setelah pembatalan | Staff terima pembatalan, cek ketersediaan       | Sisa unit bertambah                           |              |        |
| TC-15 | User membuka API staff          | Login user, buka api/cancellations.php          | Ditolak 403                                   |              |        |

## Test case umum (semua anggota)

| ID    | Skenario                        | Langkah                                                    | Hasil yang diharapkan                                  | Hasil aktual | Status |
| ----- | ------------------------------- | ---------------------------------------------------------- | ------------------------------------------------------ | ------------ | ------ |
| TC-16 | Login akun demo                 | Login admin, staff, user dengan akun demo                  | Admin & staff masuk dashboard, user ke beranda         |              |        |
| TC-17 | Login password salah 5 kali     | Masukkan password salah 5 kali                             | Login dikunci 5 menit                                  |              |        |
| TC-18 | Register email sudah dipakai    | Daftar dengan user@demo.test                               | Ditolak "email sudah terdaftar"                        |              |        |
| TC-19 | Register password lemah         | Password "12345678"                                        | Ditolak: harus berisi huruf dan angka                  |              |        |
| TC-20 | User membuka dashboard          | Login user, buka /dashboard/                               | Halaman 403                                            |              |        |
| TC-21 | Staff membuka menu admin        | Login staff, buka /dashboard/akun.php                      | Halaman 403                                            |              |        |
| TC-22 | Belum login membuka profil      | Buka /profil.php tanpa login                               | Diarahkan ke halaman login                             |              |        |
| TC-23 | Edit profil                     | Ubah nama & nomor HP di profil                             | Tersimpan, nama di navbar ikut berubah                 |              |        |
| TC-24 | CRUD jenis kamar                | Tambah, ubah tarif/stok, nonaktifkan kamar                 | Perubahan tampil di beranda                            |              |        |
| TC-25 | Hapus kamar yang pernah dipesan | Hapus Safari Tent Deluxe                                   | Kamar dinonaktifkan, bukan dihapus                     |              |        |
| TC-26 | Upload foto bukan gambar        | Upload file .pdf sebagai foto kamar                        | Ditolak                                                |              |        |
| TC-27 | CRUD artikel                    | Tambah, ubah, hapus artikel                                | Tampil/hilang di halaman Artikel                       |              |        |
| TC-28 | Kelola akun                     | Admin menambah staff baru lalu menonaktifkannya            | Staff nonaktif tidak bisa login                        |              |        |
| TC-29 | Audit log                       | Staff menerima pembatalan                                  | Tercatat di Catatan Tindakan (admin)                   |              |        |
| TC-30 | Grafik dashboard                | Ganti periode grafik                                       | Grafik penyewaan & pembatalan berubah                  |              |        |
| TC-31 | Tampilan HP                     | Buka semua halaman di lebar 360 px                         | Tidak ada geser ke samping, tabel dashboard jadi kartu |              |        |
| TC-32 | Edit & hapus di hosting         | Di URL live: edit profil, terima pembatalan, hapus artikel | Berhasil (tidak error 405)                             |              |        |
| TC-33 | Teks berbahaya (XSS)            | Isi nama `<script>alert(1)</script>`                       | Tampil sebagai teks biasa, script tidak jalan          |              |        |
