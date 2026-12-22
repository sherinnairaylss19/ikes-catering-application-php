<?php
error_reporting(E_ALL);
ini_set('display_errors', 0); // jangan cetak warning PHP ke body (merusak JSON); lihat error log Apache
ini_set('display_startup_errors', 0);
ini_set('log_errors', 1);

header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Load semua file core dan config dulu
try {
    require_once '../app/config/Config.php';
    require_once '../app/config/Database.php';
    require_once '../app/core/Model.php';
    require_once '../app/core/Controller.php';
    require_once '../app/core/ApiException.php';
    require_once '../app/core/HandlesApiErrors.php';
    require_once '../app/models/Mahasiswa.php';
    require_once '../app/services/MahasiswaService.php';
    require_once '../app/controllers/MahasiswaController.php';

    // ===== MODUL SHERIN: Kategori Paket, Paket, Pengguna, Laporan, Realtime =====
    require_once '../app/models/KategoriPaket.php';
    require_once '../app/models/Paket.php';
    require_once '../app/models/Pengguna.php';
    require_once '../app/models/Laporan.php';
    require_once '../app/services/ServiceHelpers.php';
    require_once '../app/services/RealtimeNotifier.php';
    require_once '../app/services/KategoriPaketService.php';
    require_once '../app/services/PaketService.php';
    require_once '../app/services/PenggunaService.php';
    require_once '../app/services/LaporanService.php';
    require_once '../app/controllers/KategoriPaketController.php';
    require_once '../app/controllers/PaketController.php';
    require_once '../app/controllers/PenggunaController.php';
    require_once '../app/controllers/LaporanController.php';
    // ===== AKHIR MODUL SHERIN =====

    require_once '../app/core/App.php';
    
    // Start app
    $app = new App();
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ], JSON_PRETTY_PRINT);
} catch (Error $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ], JSON_PRETTY_PRINT);
}