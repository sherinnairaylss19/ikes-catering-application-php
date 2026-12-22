<?php
/**
 * DAO tabel kategori_paket (id_kategori, nama_kategori, keterangan).
 * Pemetaan ke bentuk JSON client Swing dilakukan di KategoriPaketService.
 */
class KategoriPaket extends Model {

    public $id;
    public $nama_kategori;
    public $keterangan;

    public function __construct($db) {
        parent::__construct($db);
        $this->table = "kategori_paket";
    }

    public function getAll() {
        $query = "SELECT id_kategori, nama_kategori, keterangan
                  FROM {$this->table} ORDER BY id_kategori ASC";
        return $this->executeQuery($query);
    }

    public function getById() {
        $query = "SELECT id_kategori, nama_kategori, keterangan
                  FROM {$this->table} WHERE id_kategori = :id LIMIT 1";
        $stmt = $this->executeQuery($query, [':id' => $this->id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /** Nama kategori bersifat UNIQUE (collation case-insensitive). */
    public function existsByNama($nama, $excludeId = 0) {
        $query = "SELECT 1 FROM {$this->table}
                  WHERE nama_kategori = :nama AND id_kategori <> :id LIMIT 1";
        $stmt = $this->executeQuery($query, [':nama' => $nama, ':id' => $excludeId]);
        return (bool)$stmt->fetchColumn();
    }

    /** Jumlah paket yang memakai kategori ini (FK paket.id_kategori: ON DELETE SET NULL). */
    public function countPaket() {
        $query = "SELECT COUNT(*) FROM paket WHERE id_kategori = :id";
        $stmt = $this->executeQuery($query, [':id' => $this->id]);
        return (int)$stmt->fetchColumn();
    }

    public function create() {
        $query = "INSERT INTO {$this->table} (nama_kategori, keterangan)
                  VALUES (:nama, :keterangan)";
        $this->executeQuery($query, [
            ':nama' => $this->nama_kategori,
            ':keterangan' => $this->keterangan
        ]);
        $this->id = (int)$this->conn->lastInsertId();
        return true;
    }

    public function update() {
        $query = "UPDATE {$this->table}
                  SET nama_kategori = :nama, keterangan = :keterangan
                  WHERE id_kategori = :id";
        $this->executeQuery($query, [
            ':id' => $this->id,
            ':nama' => $this->nama_kategori,
            ':keterangan' => $this->keterangan
        ]);
        return true; // keberadaan data sudah dipastikan Service; rowCount() bernilai 0 bila data tidak berubah
    }

    public function delete() {
        $query = "DELETE FROM {$this->table} WHERE id_kategori = :id";
        $stmt = $this->executeQuery($query, [':id' => $this->id]);
        return $stmt->rowCount() > 0;
    }
}
