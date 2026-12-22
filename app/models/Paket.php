<?php
/**
 * DAO tabel paket (id_paket, id_kategori, kode_paket, nama_paket, harga, aktif).
 * id_kategori boleh NULL (FK ON DELETE SET NULL), maka kategori di-JOIN dengan LEFT JOIN.
 */
class Paket extends Model {

    public $id;
    public $id_kategori;
    public $kode_paket;
    public $nama_paket;
    public $harga;
    public $aktif;

    public function __construct($db) {
        parent::__construct($db);
        $this->table = "paket";
    }

    private function selectSql() {
        return "SELECT p.id_paket, p.id_kategori, k.nama_kategori, p.kode_paket, p.nama_paket, p.harga, p.aktif
                FROM {$this->table} p
                LEFT JOIN kategori_paket k ON k.id_kategori = p.id_kategori";
    }

    public function getAll() {
        return $this->executeQuery($this->selectSql() . " ORDER BY p.id_paket ASC");
    }

    public function getById() {
        $stmt = $this->executeQuery($this->selectSql() . " WHERE p.id_paket = :id LIMIT 1", [':id' => $this->id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function kategoriExists($idKategori) {
        $stmt = $this->executeQuery("SELECT 1 FROM kategori_paket WHERE id_kategori = :id LIMIT 1", [':id' => $idKategori]);
        return (bool)$stmt->fetchColumn();
    }

    /** kode_paket bersifat UNIQUE. */
    public function existsByKode($kode, $excludeId = 0) {
        $query = "SELECT 1 FROM {$this->table} WHERE kode_paket = :kode AND id_paket <> :id LIMIT 1";
        $stmt = $this->executeQuery($query, [':kode' => $kode, ':id' => $excludeId]);
        return (bool)$stmt->fetchColumn();
    }

    /** Paket yang sudah ada di pesanan_detail tidak boleh dihapus (FK RESTRICT). Memakai idx_detail_paket. */
    public function isUsedInPesanan() {
        $stmt = $this->executeQuery("SELECT 1 FROM pesanan_detail WHERE id_paket = :id LIMIT 1", [':id' => $this->id]);
        return (bool)$stmt->fetchColumn();
    }

    public function create() {
        $query = "INSERT INTO {$this->table} (id_kategori, kode_paket, nama_paket, harga, aktif)
                  VALUES (:id_kategori, :kode, :nama, :harga, :aktif)";
        $this->executeQuery($query, [
            ':id_kategori' => $this->id_kategori,
            ':kode' => $this->kode_paket,
            ':nama' => $this->nama_paket,
            ':harga' => $this->harga,
            ':aktif' => $this->aktif ? 1 : 0
        ]);
        $this->id = (int)$this->conn->lastInsertId();
        return true;
    }

    public function update() {
        $query = "UPDATE {$this->table}
                  SET id_kategori = :id_kategori, kode_paket = :kode, nama_paket = :nama,
                      harga = :harga, aktif = :aktif
                  WHERE id_paket = :id";
        $this->executeQuery($query, [
            ':id' => $this->id,
            ':id_kategori' => $this->id_kategori,
            ':kode' => $this->kode_paket,
            ':nama' => $this->nama_paket,
            ':harga' => $this->harga,
            ':aktif' => $this->aktif ? 1 : 0
        ]);
        return true;
    }

    public function delete() {
        $stmt = $this->executeQuery("DELETE FROM {$this->table} WHERE id_paket = :id", [':id' => $this->id]);
        return $stmt->rowCount() > 0;
    }
}
