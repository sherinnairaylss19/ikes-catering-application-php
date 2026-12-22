<?php

class KategoriPaketService {
    use ServiceHelpers;

    private $kategori; // DAO/Repository

    public function __construct(KategoriPaket $kategori) {
        $this->kategori = $kategori;
    }

    public function getAll() {
        $rows = $this->kategori->getAll()->fetchAll(PDO::FETCH_ASSOC);
        return array_map([$this, 'format'], $rows);
    }

    public function getById(int $id) {
        $this->kategori->id = $id;
        $row = $this->kategori->getById();
        if (!$row) {
            throw new ApiException('Data kategori paket tidak ditemukan', 404);
        }
        return $this->format($row);
    }

    public function create(array $input) {
        $this->kategori->nama_kategori = $this->parseNama($input);
        $this->kategori->keterangan = $this->parseKeterangan($input);

        if ($this->kategori->existsByNama($this->kategori->nama_kategori)) {
            throw new ApiException('Nama kategori sudah digunakan', 409);
        }
        $this->kategori->create();

        $created = $this->getById($this->kategori->id);
        $this->notifyRealTime('kategori_paket_updated', ['action' => 'create', 'data' => $created]);
        return $created;
    }

    public function update(int $id, array $input) {
        $this->getById($id); // 404 bila tidak ada

        $this->kategori->id = $id;
        $this->kategori->nama_kategori = $this->parseNama($input);
        $this->kategori->keterangan = $this->parseKeterangan($input);

        if ($this->kategori->existsByNama($this->kategori->nama_kategori, $id)) {
            throw new ApiException('Nama kategori sudah digunakan', 409);
        }
        $this->kategori->update();

        $this->notifyRealTime('kategori_paket_updated', ['action' => 'update', 'id' => $id]);
    }

    /** @return int jumlah paket yang menjadi tanpa kategori (FK ON DELETE SET NULL) */
    public function delete(int $id) {
        $this->getById($id); // 404 bila tidak ada

        $this->kategori->id = $id;
        $terdampak = $this->kategori->countPaket();
        if (!$this->kategori->delete()) {
            throw new ApiException('Data kategori paket tidak ditemukan', 404);
        }
        $this->notifyRealTime('kategori_paket_updated', ['action' => 'delete', 'id' => $id, 'paket_terdampak' => $terdampak]);
        return $terdampak;
    }

    private function parseNama(array $input) {
        $this->requireFields($input, ['nama_kategori' => ['nama_kategori', 'namaKategori']]);
        return $this->cleanText($this->pick($input, ['nama_kategori', 'namaKategori']), 'nama_kategori', 80);
    }

    private function parseKeterangan(array $input) {
        // Kolom DB bernama "keterangan"; Swing menamainya "deskripsi".
        return $this->cleanText($this->pick($input, ['deskripsi', 'keterangan']), 'deskripsi', 255, false);
    }

    /**
     * Pemetaan skema DB => JSON Swing (model.KategoriPaket).
     * ALIAS (tidak ada kolomnya di DB):
     *  - kode_kategori : dibentuk dari id ("KTG-001"), hanya-baca; kode yang dikirim client TIDAK disimpan.
     *  - aktif         : selalu true; status aktif kategori tidak disimpan. Harus true agar dialog Paket
     *                    (yang mensyaratkan minimal satu kategori aktif) dapat dipakai.
     */
    private function format(array $row) {
        $id = (int)$row['id_kategori'];
        return [
            'id' => $id,
            'kode_kategori' => sprintf('KTG-%03d', $id),
            'nama_kategori' => $row['nama_kategori'],
            'deskripsi' => $row['keterangan'] !== null ? $row['keterangan'] : '',
            'aktif' => true
        ];
    }
}
