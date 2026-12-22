<?php
class Config {
    public static $DB_HOST = "localhost";
    public static $DB_NAME = "ikes_catering_pos"; // SESUAIKAN bila nama database di lokal berbeda
    public static $DB_USER = "root";
    public static $DB_PASS = "";
    public static $DB_CHARSET = "utf8mb4";
    
    public static $APP_NAME = "REST API PHP";
    public static $DEBUG_MODE = true; // set false saat deploy: pesan error server tidak lagi ditampilkan ke client

    // ---------------------------------------------------------------
    // [MODUL SHERIN] Realtime WebSocket server (POST /notify).
    // SESUAIKAN: host/port harus sama dengan realtime-websocket-server (default dosen: 3000).
    // Server WS mati / lambat TIDAK menggagalkan CRUD; notifikasi hanya best-effort.
    // ---------------------------------------------------------------
    public static $WS_NOTIFY_ENABLED = true;
    public static $WS_NOTIFY_URL = "http://localhost:3000/notify";
    public static $WS_NOTIFY_TIMEOUT = 0.3; // detik, berlaku untuk connect dan menunggu balasan

    // [MODUL SHERIN] Aturan laporan.
    // Status pesanan yang TIDAK dihitung pada laporan penjualan (nilai enum pesanan.status_pesanan).
    public static $LAPORAN_STATUS_DIKECUALIKAN = ['DIBATALKAN'];

    // [MODUL SHERIN] Kolom Swing yang tidak ada di tabel paket; dikirim sebagai nilai default.
    public static $PAKET_SATUAN_DEFAULT = "porsi";
}