# ikes-catering-application-php

Application-tier berbasis PHP Native (PDO, Service Layer, dan DAO) untuk aplikasi kasir (Point of Sales) **Ike's Catering** pada Tugas Besar Pemrograman Berorientasi Objek.

> Kode dasar dimodifikasi dari repositori dosen pengampu: [fachrulpbm/realtime-application-tier-php](https://github.com/fachrulpbm/realtime-application-tier-php).

## Modul & Endpoint Utama

- **Kategori Paket** (`/kategori-paket`) — CRUD & validasi duplikasi/relasi
- **Paket** (`/paket`) — CRUD dengan relasi `kategori_id` (`LEFT JOIN`)
- **Pengguna** (`/pengguna`) — CRUD manajemen pengguna tanpa mengekspos password/hash
- **Laporan** (`/laporan`) — rekap `Harian`, `Periode`, dan `Per+Paket`

## Integrasi Realtime

Setelah operasi tulis berhasil ke MySQL (`ikes_catering_pos`), service layer mengirim notifikasi ke `POST http://localhost:3000/notify` pada [ikes-catering-realtime-server](https://github.com/sherinnairaylss19/ikes-catering-realtime-server) (dengan fallback aman bila server WebSocket sedang mati).

## Menjalankan Lokal

1. Pastikan MySQL & Apache XAMPP aktif dan database `ikes_catering_pos` sudah diimpor.
2. Tempatkan repositori di `C:\xampp\htdocs\ikes-catering-application-php`.
3. Base URL API: `http://localhost/ikes-catering-application-php/public`.