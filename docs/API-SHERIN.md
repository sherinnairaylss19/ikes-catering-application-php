# API Modul Sherin (Application-Tier)

Base URL (XAMPP): `http://localhost/ikes-catering-application-php/public`
Format respons: `{ "success": bool, "message": string, "data": ... }`. Error: `success=false` + `message`.

## Endpoint

| Resource | Method + URL | Body / Query | Sukses | Error |
|---|---|---|---|---|
| Kategori Paket | `GET /kategori-paket` | - | 200 list | - |
| | `GET /kategori-paket/{id}` | - | 200 | 404 |
| | `POST /kategori-paket` | `nama_kategori`* (`deskripsi`) | 201 + data | 422, 409 nama kembar |
| | `PUT /kategori-paket/{id}` | idem | 200 | 404, 422, 409 |
| | `DELETE /kategori-paket/{id}` | - | 200 | 404 |
| Paket | `GET /paket`, `GET /paket/{id}` | - | 200 | 404 |
| | `POST /paket` | `kategori_id`*, `kode_paket`*, `nama_paket`*, `harga`*, `tersedia` | 201 + data | 422, 409 kode kembar |
| | `PUT /paket/{id}` | idem | 200 | 404, 422, 409 |
| | `DELETE /paket/{id}` | - | 200 | 404, 409 paket sudah dipakai pesanan |
| Pengguna | `GET /pengguna`, `GET /pengguna/{id}` | - | 200 | 404 |
| | `POST /pengguna` | `username`*, `nama_lengkap`*, `id_role`* (1/2), `password`*, `aktif` | 201 + data | 422, 409 username kembar |
| | `PUT /pengguna/{id}` | idem; `password` kosong = tidak diubah | 200 | 404, 422, 409 |
| | `DELETE /pengguna/{id}` | - | 200 | 404, 409 punya pesanan / admin aktif terakhir |
| Laporan | `GET /laporan?jenis=&dari=&sampai=` | `jenis` = Harian / Periode / Per Paket; tanggal `YYYY-MM-DD` | 200 list | 422 |

`*` wajib. Field camelCase yang dikirim Swing (`kategoriId`, `kodePaket`, `namaPaket`, `namaKategori`, `namaLengkap`) juga diterima.

## Pemetaan skema DB ke JSON Swing

| JSON Swing | Kolom DB | Catatan |
|---|---|---|
| kategori.id / nama_kategori / deskripsi | `kategori_paket.id_kategori` / `nama_kategori` / `keterangan` | |
| kategori.kode_kategori | (tidak ada) | ALIAS `KTG-001`, dibentuk dari id; nilai kiriman client tidak disimpan |
| kategori.aktif | (tidak ada) | ALIAS selalu `true` |
| paket.id / kategori_id / aktif->tersedia | `paket.id_paket` / `id_kategori` / `aktif` | kategori di-LEFT JOIN (id_kategori boleh NULL) |
| paket.satuan | (tidak ada) | ALIAS `Config::$PAKET_SATUAN_DEFAULT` ("porsi") |
| paket.deskripsi | (tidak ada) | ALIAS string kosong, tidak disimpan |
| pengguna.id / username / nama_lengkap / aktif | `user.id_user` / `username` / `nama_lengkap` / `aktif` | tabel bernama `user` (tunggal) |
| pengguna.id_role + role | `user.role` ENUM('ADMIN','KASIR') | 1 = ADMIN, 2 = KASIR; tidak ada tabel `role` |
| (tidak pernah dikirim) | `user.password_hash` | disimpan dengan `password_hash()` (bcrypt) |

## Aturan laporan
- Tanggal acuan `pesanan.tanggal_pesan`; status `DIBATALKAN` dikecualikan (`Config::$LAPORAN_STATUS_DIKECUALIKAN`).
- Harian dan Periode: `SUM(total_bayar)` (setelah diskon). Per Paket: `SUM(pesanan_detail.subtotal_item)` (sebelum diskon pesanan).
- Harian: satu baris per tanggal. Periode: satu baris ringkasan (`label` = "Periode A s/d B"). Per Paket: satu baris per paket, label "KODE - Nama".

## Realtime
Setiap create/update/delete sukses mengirim `POST {Config::$WS_NOTIFY_URL}` berisi `{"event","data"}`.
Event: `paket_updated`, `kategori_paket_updated`, `pengguna_updated`. Server WS mati tidak menggagalkan CRUD.
