<?php

class PenggunaService {
    use ServiceHelpers;

    /** Swing mengirim id_role (1 = ADMIN, 2 = KASIR); di DB kolom `role` bertipe ENUM('ADMIN','KASIR'). */
    private const ROLE_BY_ID = [1 => 'ADMIN', 2 => 'KASIR'];

    private $pengguna; // DAO/Repository

    public function __construct(Pengguna $pengguna) {
        $this->pengguna = $pengguna;
    }

    public function getAll() {
        $rows = $this->pengguna->getAll()->fetchAll(PDO::FETCH_ASSOC);
        return array_map([$this, 'format'], $rows);
    }

    public function getById(int $id) {
        $this->pengguna->id = $id;
        $row = $this->pengguna->getById();
        if (!$row) {
            throw new ApiException('Data pengguna tidak ditemukan', 404);
        }
        return $this->format($row);
    }

    public function create(array $input) {
        $this->requireFields($input, [
            'username' => ['username'],
            'nama_lengkap' => ['nama_lengkap', 'namaLengkap'],
            'password' => ['password']
        ]);
        $this->pengguna->username = $this->parseUsername($input);
        $this->pengguna->nama_lengkap = $this->cleanText($this->pick($input, ['nama_lengkap', 'namaLengkap']), 'nama_lengkap', 100);
        $this->pengguna->role = $this->parseRole($input);
        $this->pengguna->aktif = $this->toBool($this->pick($input, ['aktif']), true);
        $this->pengguna->password_hash = $this->hashPassword($input['password']);

        if ($this->pengguna->existsByUsername($this->pengguna->username)) {
            throw new ApiException('Username sudah digunakan', 409);
        }
        $this->pengguna->create();

        $created = $this->getById($this->pengguna->id);
        $this->notifyRealTime('pengguna_updated', ['action' => 'create', 'id' => $created['id'], 'username' => $created['username']]);
        return $created;
    }

    public function update(int $id, array $input) {
        $current = $this->getById($id); // 404 bila tidak ada

        $this->requireFields($input, [
            'username' => ['username'],
            'nama_lengkap' => ['nama_lengkap', 'namaLengkap']
        ]);
        $this->pengguna->id = $id;
        $this->pengguna->username = $this->parseUsername($input);
        $this->pengguna->nama_lengkap = $this->cleanText($this->pick($input, ['nama_lengkap', 'namaLengkap']), 'nama_lengkap', 100);
        $this->pengguna->role = $this->parseRole($input);
        $this->pengguna->aktif = $this->toBool($this->pick($input, ['aktif']), $current['aktif']);

        // password kosong / tidak dikirim => password lama dipertahankan
        $password = $this->pick($input, ['password']);
        $this->pengguna->password_hash = ($password === null || $password === '') ? null : $this->hashPassword($password);

        if ($this->pengguna->existsByUsername($this->pengguna->username, $id)) {
            throw new ApiException('Username sudah digunakan', 409);
        }
        $masihAdminAktif = $this->pengguna->role === 'ADMIN' && $this->pengguna->aktif;
        if ($current['role'] === 'ADMIN' && $current['aktif'] && !$masihAdminAktif
            && $this->pengguna->countOtherActiveAdmins($id) === 0) {
            throw new ApiException('Tidak dapat menonaktifkan atau mengubah role admin aktif terakhir', 409);
        }
        $this->pengguna->update();

        $this->notifyRealTime('pengguna_updated', ['action' => 'update', 'id' => $id, 'username' => $this->pengguna->username]);
    }

    public function delete(int $id) {
        $current = $this->getById($id); // 404 bila tidak ada

        $this->pengguna->id = $id;
        if ($this->pengguna->hasPesanan()) {
            throw new ApiException('Pengguna tidak dapat dihapus karena sudah tercatat pada pesanan. Nonaktifkan akun (aktif = tidak) sebagai gantinya.', 409);
        }
        if ($current['role'] === 'ADMIN' && $current['aktif'] && $this->pengguna->countOtherActiveAdmins($id) === 0) {
            throw new ApiException('Tidak dapat menghapus admin aktif terakhir', 409);
        }
        if (!$this->pengguna->delete()) {
            throw new ApiException('Data pengguna tidak ditemukan', 404);
        }
        $this->notifyRealTime('pengguna_updated', ['action' => 'delete', 'id' => $id]);
    }

    private function parseUsername(array $input) {
        $username = $this->cleanText($input['username'], 'username', 50);
        if ($this->textLength($username) < 3) {
            throw new ApiException('username minimal 3 karakter', 422);
        }
        if (!preg_match('/^[A-Za-z0-9_.-]+$/', $username)) {
            throw new ApiException('username hanya boleh berisi huruf, angka, titik, garis bawah, dan tanda hubung', 422);
        }
        return $username;
    }

    /** id_role (1/2) diutamakan; "role" berupa teks ADMIN/KASIR juga diterima. */
    private function parseRole(array $input) {
        $idRole = $this->pick($input, ['id_role', 'idRole']);
        if ($idRole !== null && $idRole !== '') {
            $key = filter_var($idRole, FILTER_VALIDATE_INT);
            if ($key === false || !isset(self::ROLE_BY_ID[$key])) {
                throw new ApiException('id_role tidak valid (1 = ADMIN, 2 = KASIR)', 422);
            }
            return self::ROLE_BY_ID[$key];
        }
        $role = $this->pick($input, ['role']);
        if (is_string($role) && in_array(strtoupper(trim($role)), self::ROLE_BY_ID, true)) {
            return strtoupper(trim($role));
        }
        throw new ApiException('Field wajib diisi: id_role (1 = ADMIN, 2 = KASIR)', 422);
    }

    /** Password minimal 6 karakter (sama dengan validasi client); bcrypt hanya membaca 72 byte pertama. */
    private function hashPassword($password) {
        if (!is_string($password)) {
            throw new ApiException('password harus berupa teks', 422);
        }
        if ($this->textLength($password) < 6) {
            throw new ApiException('password minimal 6 karakter', 422);
        }
        if (strlen($password) > 72) {
            throw new ApiException('password maksimal 72 byte (sekitar 72 karakter)', 422);
        }
        return password_hash($password, PASSWORD_DEFAULT);
    }

    /**
     * Pemetaan skema DB => JSON Swing (model.Pengguna): id_user => id, role ENUM => role + id_role (1/2).
     * Tidak ada password / password_hash pada respons.
     */
    private function format(array $row) {
        $idRole = array_search($row['role'], self::ROLE_BY_ID, true);
        return [
            'id' => (int)$row['id_user'],
            'username' => $row['username'],
            'nama_lengkap' => $row['nama_lengkap'],
            'id_role' => $idRole === false ? 0 : (int)$idRole,
            'role' => $row['role'],
            'aktif' => (bool)$row['aktif']
        ];
    }
}
