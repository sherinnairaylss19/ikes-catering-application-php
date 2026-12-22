<?php
class LaporanController extends Controller {
    use HandlesApiErrors;

    private $service;

    public function __construct() {
        $db = (new Database())->getConnection();
        $laporanModel = new Laporan($db);
        $this->service = new LaporanService($laporanModel);
    }

    // GET /laporan?jenis=Harian|Periode|Per+Paket&dari=YYYY-MM-DD&sampai=YYYY-MM-DD
    public function index() {
        try {
            $result = $this->service->getLaporan($_GET);
            $this->success($result, 'Data laporan berhasil diambil');
        } catch (Throwable $e) {
            $this->respondFailure($e);
        }
    }

    // Laporan bersifat baca-saja: method lain ditolak dengan 405 (router tidak memiliki sub-route).
    public function show($id) {
        $this->error('Method tidak diizinkan untuk laporan', 405);
    }

    public function create() {
        $this->error('Method tidak diizinkan untuk laporan', 405);
    }

    public function update($id) {
        $this->error('Method tidak diizinkan untuk laporan', 405);
    }

    public function delete($id) {
        $this->error('Method tidak diizinkan untuk laporan', 405);
    }
}
