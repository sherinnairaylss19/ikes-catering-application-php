<?php

class LaporanService {
    use ServiceHelpers;

    private $laporan; // DAO/Repository

    public function __construct(Laporan $laporan) {
        $this->laporan = $laporan;
    }

    /**
     * @param array $query parameter GET: jenis (Harian | Periode | Per Paket), dari, sampai (YYYY-MM-DD)
     * @return array daftar baris {label, jumlah_pesanan, total_porsi, total_pendapatan}
     */
    public function getLaporan(array $query) {
        $this->requireFields($query, ['jenis' => ['jenis'], 'dari' => ['dari'], 'sampai' => ['sampai']]);

        $jenis = $this->normalizeJenis($query['jenis']);
        $dari = $this->parseTanggal($query['dari'], 'dari');
        $sampai = $this->parseTanggal($query['sampai'], 'sampai');
        if ($dari > $sampai) {
            throw new ApiException('Tanggal "dari" tidak boleh setelah tanggal "sampai"', 422);
        }
        $dariStr = $dari->format('Y-m-d');
        $sampaiStr = $sampai->format('Y-m-d');
        $sampaiExclusive = $sampai->modify('+1 day')->format('Y-m-d');

        if ($jenis === 'harian') {
            $rows = $this->laporan->harian($dariStr, $sampaiExclusive);
            return array_map(function ($r) {
                return $this->item($r['label'], $r);
            }, $rows);
        }
        if ($jenis === 'periode') {
            $row = $this->laporan->periode($dariStr, $sampaiExclusive);
            return [$this->item("Periode {$dariStr} s/d {$sampaiStr}", $row)];
        }
        $rows = $this->laporan->perPaket($dariStr, $sampaiExclusive);
        return array_map(function ($r) {
            return $this->item($r['kode_paket'] . ' - ' . $r['nama_paket'], $r);
        }, $rows);
    }

    /** Swing mengirim "Harian", "Periode", "Per Paket" (spasi dapat berubah menjadi "+" atau "_"). */
    private function normalizeJenis($value) {
        $jenis = strtolower(trim(preg_replace('/[\s_+\-]+/', ' ', (string)$value)));
        $map = ['harian' => 'harian', 'periode' => 'periode', 'per paket' => 'paket', 'paket' => 'paket'];
        if (!isset($map[$jenis])) {
            throw new ApiException('jenis tidak valid. Gunakan: Harian, Periode, atau Per Paket', 422);
        }
        return $map[$jenis];
    }

    private function parseTanggal($value, $label) {
        $date = is_string($value) ? DateTimeImmutable::createFromFormat('!Y-m-d', $value) : false;
        if (!$date || $date->format('Y-m-d') !== $value) {
            throw new ApiException("Tanggal \"$label\" tidak valid. Gunakan format YYYY-MM-DD", 422);
        }
        return $date;
    }

    private function item($label, array $row) {
        return [
            'label' => $label,
            'jumlah_pesanan' => (int)$row['jumlah_pesanan'],
            'total_porsi' => (int)$row['total_porsi'],
            'total_pendapatan' => (int)$row['total_pendapatan']
        ];
    }
}
