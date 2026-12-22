<?php
class PaketController extends Controller {
    use HandlesApiErrors;

    private $service;

    public function __construct() {
        $db = (new Database())->getConnection();
        $model = new Paket($db);
        $this->service = new PaketService($model);
    }

    // GET /paket
    public function index() {
        try {
            $result = $this->service->getAll();
            $this->success($result, 'Data paket berhasil diambil');
        } catch (Throwable $e) {
            $this->respondFailure($e);
        }
    }

    // GET /paket/{id}
    public function show($id) {
        try {
            $result = $this->service->getById($this->requireId($id));
            $this->success($result, 'Data paket ditemukan');
        } catch (Throwable $e) {
            $this->respondFailure($e);
        }
    }

    // POST /paket
    public function create() {
        try {
            $created = $this->service->create($this->readJsonBody());
            $this->success($created, 'Paket berhasil ditambahkan', 201);
        } catch (Throwable $e) {
            $this->respondFailure($e);
        }
    }

    // PUT /paket/{id}
    public function update($id) {
        try {
            $this->service->update($this->requireId($id), $this->readJsonBody());
            $this->success(null, 'Data paket berhasil diperbarui');
        } catch (Throwable $e) {
            $this->respondFailure($e);
        }
    }

    // DELETE /paket/{id}
    public function delete($id) {
        try {
            $this->service->delete($this->requireId($id));
            $this->success(null, 'Paket berhasil dihapus');
        } catch (Throwable $e) {
            $this->respondFailure($e);
        }
    }
}
