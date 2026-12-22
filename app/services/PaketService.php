<?php

class PaketService {
    use ServiceHelpers;

    private $paket; // DAO/Repository

    public function __construct(Paket $paket) {
        $this->paket = $paket;
    }

    public function getAll() {
        $rows = $this->paket->getAll()->fetchAll(PDO::FETCH_ASSOC);
        return array_map([$this, 'format'], $rows);
    }

    public function getById(int $id) {
        $this->paket->id = $id;
        $row = $this->paket->getById();
        if (!$row) {
            throw new ApiException('Data paket tidak ditemukan', 404);
        }
        return $this->format($row);
    }

    public function create(array $input) {
        $this->fillFromInput($input, 0, true);
        $this->paket->create();

        $created = $this->getById($this->paket->id);
        $this->notifyRealTime('paket_updated', ['action' => 'create', 'data' => $created]);
        return $created;
    }

    public function update(int $id, array $input) {
        $current = $this->getById($id); // 404 bila tidak ada

        $this->paket->id = $id;
        $this->fillFromInput($input, $id, $current['tersedia']);
        $this->paket->update();

        $this->notifyRealTime('paket_updated', ['action' => 'update', 'id' => $id]);
    }

    public function delete(int $id) {
        $this->getById($id); // 404 bila tidak ada

        $this->paket->id = $id;
        if ($this->paket->isUsedInPesanan()) {
            throw new ApiException('Paket tidak dapat dihapus karena sudah dipakai pada pesanan. Nonaktifkan paket (tersedia = tidak) sebagai gantinya.', 409);
        }
        if (!$this->paket->delete()) {
            throw new ApiException('Data paket tidak ditemukan', 404);
        }
        $this->notifyRealTime('paket_updated', ['action' => 'delete', 'id' => $id]);
    }

    /** Validasi + isi properti DAO. $defaultTersedia dipakai bila field tersedia tidak dikirim. */
    private function fillFromInput(array $input, int $excludeId, bool $defaultTersedia) {
        $this->requireFields($input, [
            'kategori_id' => ['kategori_id', 'kategoriId'],
            'kode_paket' => ['kode_paket', 'kodePaket'],
            'nama_paket' => ['nama_paket', 'namaPaket'],
            'harga' => ['harga']
        ]);

        $kategoriId = $this->toId($this->pick($input, ['kategori_id', 'kategoriId']), 'kategori_id');
        $kode = $this->cleanText($this->pick($input, ['kode_paket', 'kodePaket']), 'kode_paket', 30);
        $nama = $this->cleanText($this->pick($input, ['nama_paket', 'namaPaket']), 'nama_paket', 120);
        $harga = $this->parseHarga($input['harga']);
        $tersedia = $this->toBool($this->pick($input, ['tersedia', 'aktif']), $defaultTersedia);

        if (!$this->paket->kategoriExists($kategoriId)) {
            throw new ApiException('Kategori paket (kategori_id) tidak ditemukan', 422);
        }
        if ($this->paket->existsByKode($kode, $excludeId)) {
            throw new ApiException('Kode paket sudah digunakan', 409);
        }

        $this->paket->id_kategori = $kategoriId;
        $this->paket->kode_paket = $kode;
        $this->paket->nama_paket = $nama;
        $this->paket->harga = $harga;
        $this->paket->aktif = $tersedia;
    }

    /** Harga disimpan sebagai bigint (Rupiah utuh). Menerima 35000, 35000.0, atau "35000". */
    private function parseHarga($value) {
        if (is_bool($value) || !is_numeric($value)) {
            throw new ApiException('harga harus berupa angka', 422);
        }
        $number = $value + 0;
        if ($number != floor($number)) {
            throw new ApiException('harga harus bilangan bulat (Rupiah)', 422);
        }
        if ($number <= 0 || $number > 999999999999) {
            throw new ApiException('harga harus lebih dari 0 dan wajar', 422);
        }
        return (int)$number;
    }

    /**
     * Pemetaan skema DB => JSON Swing (model.Paket).
     *  id_paket => id, id_kategori => kategori_id, aktif => tersedia, nama_kategori dari JOIN.
     * ALIAS (tidak ada kolomnya di DB): satuan = Config::$PAKET_SATUAN_DEFAULT, deskripsi = "" (tidak disimpan).
     */
    private function format(array $row) {
        return [
            'id' => (int)$row['id_paket'],
            'kategori_id' => $row['id_kategori'] !== null ? (int)$row['id_kategori'] : null,
            'nama_kategori' => $row['nama_kategori'],
            'kode_paket' => $row['kode_paket'],
            'nama_paket' => $row['nama_paket'],
            'harga' => (int)$row['harga'],
            'satuan' => Config::$PAKET_SATUAN_DEFAULT,
            'deskripsi' => '',
            'tersedia' => (bool)$row['aktif']
        ];
    }
}
