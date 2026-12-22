<?php
class KategoriPaketController extends Controller {
    use HandlesApiErrors;

    private $service;

    public function __construct() {
        $db = (new Database())->getConnection();
        $model = new KategoriPaket($db);
        $this->service = new KategoriPaketService($model);
    }

    // GET /kategori-paket
    public function index() {
        try {
            $result = $this->service->getAll();
            $this->success($result, 'Data kategori paket berhasil diambil');
        } catch (Throwable $e) {
            $this->respondFailure($e);
        }
    }

    // GET /kategori-paket/{id}
    public function show($id) {
        try {
            $result = $this->service->getById($this->requireId($id));
            $this->success($result, 'Data kategori paket ditemukan');
        } catch (Throwable $e) {
            $this->respondFailure($e);
        }
    }

    // POST /kategori-paket
    public function create() {
        try {
            $created = $this->service->create($this->readJsonBody());
            $this->success($created, 'Kategori paket berhasil ditambahkan', 201);
        } catch (Throwable $e) {
            $this->respondFailure($e);
        }
    }

    // PUT /kategori-paket/{id}
    public function update($id) {
        try {
            $this->service->update($this->requireId($id), $this->readJsonBody());
            $this->success(null, 'Data kategori paket berhasil diperbarui');
        } catch (Throwable $e) {
            $this->respondFailure($e);
        }
    }

    // DELETE /kategori-paket/{id}
    public function delete($id) {
        try {
            $terdampak = $this->service->delete($this->requireId($id));
            $message = 'Kategori paket berhasil dihapus';
            if ($terdampak > 0) {
                $message .= " ($terdampak paket kini tanpa kategori)";
            }
            $this->success(null, $message);
        } catch (Throwable $e) {
            $this->respondFailure($e);
        }
    }
}
