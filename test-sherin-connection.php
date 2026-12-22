<?php
// Cek cepat modul Sherin (Kategori Paket, Paket, Pengguna, Laporan, Realtime).
// Jalankan di browser: http://localhost/ikes-catering-application-php/test-sherin-connection.php
// atau CLI:            php test-sherin-connection.php
// HAPUS file ini sebelum deploy (menampilkan info database).
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: text/plain; charset=UTF-8');

function line($ok, $text) { echo ($ok ? '[OK]   ' : '[GAGAL] ') . $text . "\n"; }

echo "=== 1. Ekstensi PHP ===\n";
line(extension_loaded('pdo_mysql'), 'pdo_mysql (wajib)');
line(extension_loaded('mbstring'), 'mbstring (disarankan; kode tetap jalan tanpa ini)');
line(function_exists('password_hash'), 'password_hash tersedia (PHP ' . PHP_VERSION . ')');

echo "\n=== 2. File modul ===\n";
$files = [
    'app/config/Config.php', 'app/config/Database.php', 'app/core/App.php', 'app/core/ApiException.php',
    'app/core/HandlesApiErrors.php', 'app/models/KategoriPaket.php', 'app/models/Paket.php',
    'app/models/Pengguna.php', 'app/models/Laporan.php', 'app/services/ServiceHelpers.php',
    'app/services/RealtimeNotifier.php', 'app/services/KategoriPaketService.php',
    'app/services/PaketService.php', 'app/services/PenggunaService.php', 'app/services/LaporanService.php',
    'app/controllers/KategoriPaketController.php', 'app/controllers/PaketController.php',
    'app/controllers/PenggunaController.php', 'app/controllers/LaporanController.php',
];
$allFiles = true;
foreach ($files as $f) {
    $exists = file_exists(__DIR__ . '/' . $f);
    $allFiles = $allFiles && $exists;
    if (!$exists) { line(false, "$f tidak ditemukan"); }
}
line($allFiles, 'seluruh ' . count($files) . ' file modul ada');

echo "\n=== 3. Koneksi database ===\n";
require_once __DIR__ . '/app/config/Config.php';
require_once __DIR__ . '/app/config/Database.php';
$conn = (new Database())->getConnection(); // gagal => JSON error dari Database lalu berhenti
line((bool)$conn, 'terhubung ke database "' . Config::$DB_NAME . '" di ' . Config::$DB_HOST);

echo "\n=== 4. Tabel yang dipakai modul Sherin ===\n";
$tables = ['kategori_paket', 'paket', 'user', 'pesanan', 'pesanan_detail'];
foreach ($tables as $t) {
    try {
        $n = $conn->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
        line(true, "$t : $n baris");
    } catch (Exception $e) {
        line(false, "$t : " . $e->getMessage());
    }
}
try {
    $cols = $conn->query("SHOW COLUMNS FROM `user`")->fetchAll(PDO::FETCH_COLUMN);
    $need = ['id_user', 'username', 'password_hash', 'nama_lengkap', 'role', 'aktif'];
    $missing = array_diff($need, $cols);
    line(empty($missing), 'kolom tabel user sesuai' . (empty($missing) ? '' : ' (kurang: ' . implode(', ', $missing) . ')'));
} catch (Exception $e) {
    line(false, 'kolom tabel user: ' . $e->getMessage());
}

echo "\n=== 5. Realtime WebSocket server (opsional) ===\n";
require_once __DIR__ . '/app/services/RealtimeNotifier.php';
$t = microtime(true);
$sent = RealtimeNotifier::notify('paket_updated', ['action' => 'ping']);
$ms = round((microtime(true) - $t) * 1000);
line($sent, 'POST ' . Config::$WS_NOTIFY_URL . " ({$ms} ms)");
if (!$sent) {
    echo "       Server WS tidak aktif / tidak membalas. Ini TIDAK menggagalkan CRUD (hanya realtime yang nonaktif).\n";
}
echo "\nSelesai.\n";
