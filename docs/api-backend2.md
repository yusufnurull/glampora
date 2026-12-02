# Dokumentasi API — Backend 2 (Reservasi, Check-in, Pembatalan)

Base URL lokal: `http://localhost/glampora/api/`

## Aturan umum

- Semua response berformat JSON:
  - Berhasil: `{"success": true, "data": {...}}`
  - Gagal: `{"success": false, "message": "...", "errors": {"nama_field": "pesan"}}`
- Request POST/PUT wajib membawa header:
  - `X-Requested-With: XMLHttpRequest` (proteksi dasar CSRF; jQuery mengirimnya otomatis)
  - `Content-Type: application/json`
- Endpoint yang butuh login memakai session cookie dari `POST api/auth.php?aksi=login`.

| Kode HTTP | Arti                                                                    |
| --------- | ----------------------------------------------------------------------- |
| 200 / 201 | Berhasil / data baru dibuat                                             |
| 401       | Belum login                                                             |
| 403       | Role tidak punya akses, atau header X-Requested-With tidak ada          |
| 404       | Data tidak ditemukan                                                    |
| 409       | Bentrok dengan kondisi data (stok habis, sudah dibayar, sudah diproses) |
| 410       | Batas waktu pembayaran habis                                            |
| 422       | Input tidak valid                                                       |
| 429       | Terlalu banyak percobaan                                                |

## Ringkasan endpoint

| Method | Endpoint                                         | Akses                                    | Fungsi                                |
| ------ | ------------------------------------------------ | ---------------------------------------- | ------------------------------------- |
| GET    | `availability.php`                               | Publik                                   | Cek sisa unit & hitung harga          |
| POST   | `bookings.php`                                   | Publik                                   | Buat booking (status PENDING_PAYMENT) |
| GET    | `bookings.php?kode=`                             | Pemilik / staff / tamu di sesi yang sama | Detail booking                        |
| GET    | `bookings.php?mine=1`                            | User login                               | Riwayat booking + status pembatalan   |
| GET    | `bookings.php?status=&dari=&sampai=&q=&halaman=` | Staff, Admin                             | Tabel transaksi                       |
| POST   | `payments.php`                                   | Pemilik booking                          | Pembayaran simulasi                   |
| POST   | `checkin.php`                                    | Publik                                   | Verifikasi check-in                   |
| POST   | `cancellations.php`                              | User login (pemilik)                     | Ajukan pembatalan                     |
| GET    | `cancellations.php?status=`                      | Staff, Admin                             | Daftar pengajuan                      |
| PUT    | `cancellations.php?id=`                          | Staff, Admin                             | Terima / tolak pengajuan              |

---

## GET `availability.php`

Parameter: `room_type_id`, `check_in` (YYYY-MM-DD), `check_out`, `unit` (default 1), `asuransi` (0/1).

Contoh: `availability.php?room_type_id=4&check_in=2026-12-20&check_out=2026-12-22&unit=1&asuransi=1`

```json
{
  "success": true,
  "data": {
    "tersedia": 2,
    "cukup": true,
    "unit": 1,
    "malam": 2,
    "tarif_per_malam": 1400000,
    "persen_asuransi": 10,
    "subtotal": 2800000,
    "biaya_asuransi": 280000,
    "total": 3080000,
    "kamar": { "id": 4, "nama": "Forest Cabin", "kapasitas": 3 }
  }
}
```

Gagal: 404 kamar tidak ada, 422 tanggal tidak valid (`errors.tanggal`).

## POST `bookings.php`

```json
{
  "room_type_id": 4,
  "check_in": "2026-12-20",
  "check_out": "2026-12-22",
  "jumlah_unit": 1,
  "nama_tamu": "Budi",
  "email_tamu": "budi@mail.com",
  "telepon_tamu": "081299990000",
  "dengan_asuransi": true
}
```

Response 201: data booking (`kode`, `status: "PENDING_PAYMENT"`, `batas_bayar`, `subtotal`, `biaya_asuransi`, `total`, dll.)
dan `redirect` ke halaman pembayaran.

Gagal: 422 validasi (`errors` per field), 409 stok tidak cukup (`"Maaf, kamar sudah penuh pada tanggal tersebut."`).

Catatan: harga dihitung ulang di server. Cek stok dan penyimpanan berjalan dalam satu transaksi dengan
`SELECT ... FOR UPDATE`, sehingga unit terakhir tidak bisa terpesan dua kali.

## GET `bookings.php?mine=1`

Daftar booking milik user login. Setiap item ditambah:

```json
{
  "bisa_dibatalkan": true,
  "perkiraan_refund": {
    "persen": 100,
    "jumlah": 2200000,
    "hari_sebelum": 10,
    "keterangan": "Dengan asuransi, diajukan H-10 (lebih dari 3 hari)"
  },
  "pembatalan": null
}
```

Jika sudah mengajukan pembatalan, `pembatalan` berisi `status` (PENDING/APPROVED/REJECTED), `persen_refund`,
`jumlah_refund`, `catatan_admin`, `diajukan`.

## POST `payments.php`

Body: `{"kode": "GLP-7X2K9Q"}` → `{"kode": "...", "status": "CONFIRMED", "referensi": "SIM-20261220...", "jumlah": 3080000}`

Gagal: 404 booking tidak ditemukan, 409 sudah dibayar / dibatalkan, 410 lewat 30 menit (booking otomatis CANCELLED).

## POST `checkin.php`

Body: `{"kode": "GLP-7X2K9Q", "kontak": "budi@mail.com"}`. `kontak` boleh email atau nomor HP dalam format apa pun
(`0812...`, `+62 812-...`).

Response: data booking + `status_checkin`, `qr_teks`, `fasilitas`.

| status_checkin | Arti                                                            |
| -------------- | --------------------------------------------------------------- |
| BERHASIL       | Hari ini dalam masa menginap, status booking menjadi CHECKED_IN |
| SUDAH_CHECKIN  | Sudah check-in sebelumnya, kartu ditampilkan lagi               |
| BELUM_WAKTUNYA | Booking valid, tanggal check-in belum tiba                      |

Gagal: 404 kode/kontak tidak cocok, 409 belum dibayar / dibatalkan / sudah selesai, 429 lebih dari 10 percobaan gagal.

## POST `cancellations.php`

Body: `{"booking_id": 12, "alasan": "Ada pekerjaan mendadak di luar kota"}` (alasan 10–500 karakter).

Response 201: `{"id": 3, "status": "PENDING", "perkiraan_refund": {...}}`

Gagal: 404 bukan milik user, 409 belum dibayar / tanggal check-in sudah tiba / sudah pernah diajukan.

## GET `cancellations.php?status=PENDING`

`status`: `PENDING` (default), `APPROVED`, `REJECTED`, atau `SEMUA`. Pengajuan PENDING menyertakan `perkiraan_refund`.

## PUT `cancellations.php?id=3`

Body: `{"aksi": "terima", "catatan": ""}` atau `{"aksi": "tolak", "catatan": "Alasan penolakan"}`.

Jika diterima, dalam satu transaksi:

1. Pengajuan menjadi APPROVED, refund dihitung dari tanggal pengajuan.
2. Booking menjadi CANCELLED (stok otomatis kembali).
3. Pembayaran menjadi REFUNDED jika refund > 0.
4. Tindakan dicatat di audit log (`PEMBATALAN_TERIMA` / `PEMBATALAN_TOLAK`).

Gagal: 422 aksi tidak valid / catatan kosong saat menolak, 409 sudah diproses atau booking tidak lagi CONFIRMED.

## Aturan refund

| Kondisi                                                      | Refund (dari harga kamar) |
| ------------------------------------------------------------ | ------------------------- |
| Dengan asuransi, diajukan lebih dari 3 hari sebelum check-in | 100%                      |
| Dengan asuransi, diajukan 3 hari atau kurang                 | 50%                       |
| Tanpa asuransi                                               | 0%                        |

Biaya asuransi (10%) tidak dikembalikan.
