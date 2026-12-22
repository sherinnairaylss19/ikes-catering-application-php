<?php
class PenggunaController extends Controller {
    use HandlesApiErrors;

    private $service;

    public function __construct() {
        $db = (new Database())->getConnection();
        $model = new Pengguna($db);
        $this->service = new PenggunaService($model);
    }

    // GET /pengguna
    public function index() {
        try {
            $result = $this->service->getAll();
            $this->success($result, 'Data pengguna berhasil diambil');
        } catch (Throwable $e) {
            $this->respondFailure($e);
        }
    }

    // GET /pengguna/{id}
    public function show($id) {
        try {
            $result = $this->service->getById($this->requireId($id));
            $this->success($result, 'Data pengguna ditemukan');
        } catch (Throwable $e) {
            $this->respondFailure($e);
        }
    }

    // POST /pengguna
    public function create() {
        try {
            $created = $this->service->create($this->readJsonBody());
            $this->success($created, 'Pengguna berhasil ditambahkan', 201);
        } catch (Throwable $e) {
            $this->respondFailure($e);
        }
    }

    // PUT /pengguna/{id}
    public function update($id) {
        try {
            $this->service->update($this->requireId($id), $this->readJsonBody());
            $this->success(null, 'Data pengguna berhasil diperbarui');
        } catch (Throwable $e) {
            $this->respondFailure($e);
        }
    }

    // DELETE /pengguna/{id}
    public function delete($id) {
        try {
            $this->service->delete($this->requireId($id));
            $this->success(null, 'Pengguna berhasil dihapus');
        } catch (Throwable $e) {
            $this->respondFailure($e);
        }
    }
}
