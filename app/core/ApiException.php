<?php
/**
 * Exception yang membawa kode HTTP dan pesan yang AMAN ditampilkan ke client
 * (validasi gagal, data tidak ditemukan, konflik data, dst).
 * Exception lain (PDOException, dll) dianggap error server dan tidak dibocorkan.
 */
class ApiException extends Exception {
    private $httpCode;

    public function __construct(string $message, int $httpCode = 400, ?Throwable $previous = null) {
        parent::__construct($message, 0, $previous);
        $this->httpCode = $httpCode;
    }

    public function getHttpCode(): int {
        return $this->httpCode;
    }
}
