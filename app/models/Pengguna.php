<?php
/**
 * DAO tabel `user` (id_user, username, password_hash, nama_lengkap, role ENUM('ADMIN','KASIR'), aktif, created_at).
 * Kolom password_hash TIDAK PERNAH dibaca (SELECT eksplisit tanpa kolom itu), hanya ditulis saat create/update.
 */
class Pengguna extends Model {

    public $id;
    public $username;
    public $password_hash; // null saat update = password tidak diubah
    public $nama_lengkap;
    public $role;
    public $aktif;

    public function __construct($db) {
        parent::__construct($db);
        $this->table = "`user`";
    }

    public function getAll() {
        $query = "SELECT id_user, username, nama_lengkap, role, aktif
                  FROM {$this->table} ORDER BY id_user ASC";
        return $this->executeQuery($query);
    }

    public function getById() {
        $query = "SELECT id_user, username, nama_lengkap, role, aktif
                  FROM {$this->table} WHERE id_user = :id LIMIT 1";
        $stmt = $this->executeQuery($query, [':id' => $this->id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /** username bersifat UNIQUE. */
    public function existsByUsername($username, $excludeId = 0) {
        $query = "SELECT 1 FROM {$this->table} WHERE username = :u AND id_user <> :id LIMIT 1";
        $stmt = $this->executeQuery($query, [':u' => $username, ':id' => $excludeId]);
        return (bool)$stmt->fetchColumn();
    }

    /** Jumlah ADMIN aktif selain id tertentu (untuk mencegah akun admin terakhir hilang). */
    public function countOtherActiveAdmins($excludeId) {
        $query = "SELECT COUNT(*) FROM {$this->table}
                  WHERE role = 'ADMIN' AND aktif = 1 AND id_user <> :id";
        $stmt = $this->executeQuery($query, [':id' => $excludeId]);
        return (int)$stmt->fetchColumn();
    }

    /** Pengguna yang pernah mencatat pesanan tidak boleh dihapus (FK RESTRICT pesanan.id_user). */
    public function hasPesanan() {
        $stmt = $this->executeQuery("SELECT 1 FROM pesanan WHERE id_user = :id LIMIT 1", [':id' => $this->id]);
        return (bool)$stmt->fetchColumn();
    }

    public function create() {
        $query = "INSERT INTO {$this->table} (username, password_hash, nama_lengkap, role, aktif)
                  VALUES (:username, :hash, :nama, :role, :aktif)";
        $this->executeQuery($query, [
            ':username' => $this->username,
            ':hash' => $this->password_hash,
            ':nama' => $this->nama_lengkap,
            ':role' => $this->role,
            ':aktif' => $this->aktif ? 1 : 0
        ]);
        $this->id = (int)$this->conn->lastInsertId();
        return true;
    }

    public function update() {
        $sets = "username = :username, nama_lengkap = :nama, role = :role, aktif = :aktif";
        $params = [
            ':id' => $this->id,
            ':username' => $this->username,
            ':nama' => $this->nama_lengkap,
            ':role' => $this->role,
            ':aktif' => $this->aktif ? 1 : 0
        ];
        if ($this->password_hash !== null) {
            $sets .= ", password_hash = :hash";
            $params[':hash'] = $this->password_hash;
        }
        $this->executeQuery("UPDATE {$this->table} SET {$sets} WHERE id_user = :id", $params);
        return true;
    }

    public function delete() {
        $stmt = $this->executeQuery("DELETE FROM {$this->table} WHERE id_user = :id", [':id' => $this->id]);
        return $stmt->rowCount() > 0;
    }
}
