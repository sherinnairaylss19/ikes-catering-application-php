<?php
/**
 * DAO laporan penjualan (read-only) atas tabel pesanan dan pesanan_detail.
 *
 * Aturan (dapat diubah di Config):
 *  - Tanggal acuan   : pesanan.tanggal_pesan (kolom ber-index idx_pesanan_tanggal_pesan).
 *  - Status dikecualikan: Config::$LAPORAN_STATUS_DIKECUALIKAN (default DIBATALKAN).
 *  - Pendapatan harian/periode = SUM(pesanan.total_bayar) (setelah diskon).
 *  - Pendapatan per paket     = SUM(pesanan_detail.subtotal_item) (sebelum diskon pesanan,
 *    karena diskon disimpan di level pesanan, bukan per item).
 * Rentang memakai [dari 00:00:00, sampai+1 hari) agar index dapat dipakai (tanpa fungsi pada kolom di WHERE).
 */
class Laporan extends Model {

    public function __construct($db) {
        parent::__construct($db);
        $this->table = "pesanan";
    }

    /** Placeholder NOT IN (...) untuk status yang dikecualikan. */
    private function statusFilter(array &$params, $column) {
        $statuses = array_values(Config::$LAPORAN_STATUS_DIKECUALIKAN);
        if (empty($statuses)) {
            return '';
        }
        $holders = [];
        foreach ($statuses as $i => $status) {
            $key = ':st' . $i;
            $holders[] = $key;
            $params[$key] = $status;
        }
        return " AND {$column} NOT IN (" . implode(', ', $holders) . ")";
    }

    /** Satu baris per tanggal pesan. */
    public function harian($dari, $sampaiExclusive) {
        $params = [':dari' => $dari, ':sampai' => $sampaiExclusive];
        $query = "SELECT DATE(tanggal_pesan) AS label,
                         COUNT(*) AS jumlah_pesanan,
                         COALESCE(SUM(total_porsi), 0) AS total_porsi,
                         COALESCE(SUM(total_bayar), 0) AS total_pendapatan
                  FROM pesanan
                  WHERE tanggal_pesan >= :dari AND tanggal_pesan < :sampai"
                  . $this->statusFilter($params, 'status_pesanan') . "
                  GROUP BY DATE(tanggal_pesan)
                  ORDER BY label ASC";
        return $this->executeQuery($query, $params)->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Satu baris ringkasan untuk seluruh rentang (selalu satu baris, nol bila tidak ada pesanan). */
    public function periode($dari, $sampaiExclusive) {
        $params = [':dari' => $dari, ':sampai' => $sampaiExclusive];
        $query = "SELECT COUNT(*) AS jumlah_pesanan,
                         COALESCE(SUM(total_porsi), 0) AS total_porsi,
                         COALESCE(SUM(total_bayar), 0) AS total_pendapatan
                  FROM pesanan
                  WHERE tanggal_pesan >= :dari AND tanggal_pesan < :sampai"
                  . $this->statusFilter($params, 'status_pesanan');
        return $this->executeQuery($query, $params)->fetch(PDO::FETCH_ASSOC);
    }

    /** Satu baris per paket, diurutkan dari pendapatan terbesar. */
    public function perPaket($dari, $sampaiExclusive) {
        $params = [':dari' => $dari, ':sampai' => $sampaiExclusive];
        $query = "SELECT pk.kode_paket, pk.nama_paket,
                         COUNT(DISTINCT d.id_pesanan) AS jumlah_pesanan,
                         COALESCE(SUM(d.jumlah_porsi), 0) AS total_porsi,
                         COALESCE(SUM(d.subtotal_item), 0) AS total_pendapatan
                  FROM pesanan p
                  INNER JOIN pesanan_detail d ON d.id_pesanan = p.id_pesanan
                  INNER JOIN paket pk ON pk.id_paket = d.id_paket
                  WHERE p.tanggal_pesan >= :dari AND p.tanggal_pesan < :sampai"
                  . $this->statusFilter($params, 'p.status_pesanan') . "
                  GROUP BY pk.id_paket, pk.kode_paket, pk.nama_paket
                  ORDER BY total_pendapatan DESC, pk.nama_paket ASC";
        return $this->executeQuery($query, $params)->fetchAll(PDO::FETCH_ASSOC);
    }
}
