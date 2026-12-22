<?php
/**
 * Helper validasi/sanitasi yang dipakai bersama oleh Service modul Sherin
 * (menggantikan validateRequired/sanitize/notifyRealTime yang di boilerplate diduplikasi per service).
 */
trait ServiceHelpers {
    /** Ambil nilai pertama yang ada dari beberapa kemungkinan nama key (snake_case / camelCase). */
    protected function pick(array $input, array $keys, $default = null) {
        foreach ($keys as $key) {
            if (array_key_exists($key, $input)) {
                return $input[$key];
            }
        }
        return $default;
    }

    /**
     * Pastikan semua field wajib ada dan tidak kosong.
     * $spec: ['nama_field' => ['nama_field', 'namaField'], ...]
     */
    protected function requireFields(array $input, array $spec): void {
        $missing = [];
        foreach ($spec as $label => $keys) {
            $value = $this->pick($input, $keys);
            if ($value === null || (is_string($value) && trim($value) === '')) {
                $missing[] = $label;
            }
        }
        if (!empty($missing)) {
            throw new ApiException('Field wajib diisi: ' . implode(', ', $missing), 422);
        }
    }

    /**
     * Bersihkan teks: trim, buang tag HTML dan karakter kontrol, batasi panjang.
     * Sengaja TIDAK memakai htmlspecialchars (boilerplate memakainya) karena client Swing menampilkan
     * teks mentah: "Nasi & Box" akan tersimpan sebagai "Nasi &amp; Box" bila di-encode saat simpan.
     * Keamanan SQL dijamin oleh PDO prepared statement, bukan oleh sanitasi ini.
     */
    protected function cleanText($value, string $label, int $maxLength, bool $required = true): ?string {
        if ($value === null) {
            if ($required) {
                throw new ApiException("$label wajib diisi", 422);
            }
            return null;
        }
        if (!is_scalar($value) || is_bool($value)) {
            throw new ApiException("$label harus berupa teks", 422);
        }
        $text = strip_tags((string)$value);
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $text);
        if ($text === null) {
            throw new ApiException("$label mengandung karakter yang tidak valid", 422);
        }
        $text = trim($text);
        if ($text === '') {
            if ($required) {
                throw new ApiException("$label wajib diisi", 422);
            }
            return null;
        }
        if ($this->textLength($text) > $maxLength) {
            throw new ApiException("$label maksimal $maxLength karakter", 422);
        }
        return $text;
    }

    /** Panjang teks dalam karakter UTF-8; tetap berfungsi bila ekstensi mbstring tidak aktif. */
    protected function textLength(string $text): int {
        if (function_exists('mb_strlen')) {
            return mb_strlen($text, 'UTF-8');
        }
        $count = preg_match_all('/./us', $text);
        return $count === false ? strlen($text) : $count;
    }

    protected function toBool($value, bool $default): bool {
        if ($value === null) {
            return $default;
        }
        if (is_bool($value)) {
            return $value;
        }
        if (is_int($value) || is_float($value)) {
            return $value != 0;
        }
        if (is_string($value)) {
            $v = strtolower(trim($value));
            if (in_array($v, ['1', 'true', 'on', 'ya', 'yes'], true)) {
                return true;
            }
            if (in_array($v, ['0', 'false', 'off', 'tidak', 'no', ''], true)) {
                return false;
            }
        }
        throw new ApiException('Nilai status (aktif/tersedia) harus true atau false', 422);
    }

    protected function toId($value, string $label): int {
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            throw new ApiException("$label tidak valid", 422);
        }
        return $id;
    }

    /** Pola notifyRealTime milik boilerplate; pengiriman dilakukan oleh RealtimeNotifier (tidak pernah melempar error). */
    protected function notifyRealTime(string $event, array $data): void {
        RealtimeNotifier::notify($event, $data);
    }
}
