<?php
/**
 * Trait untuk Controller: membaca body JSON dan memetakan exception ke respons JSON konsisten
 * {"success":false,"message":"..."} dengan status code yang sesuai.
 * Dipakai bersama method success()/error()/getJsonInput() milik core/Controller.
 */
trait HandlesApiErrors {
    /** Body JSON wajib berupa objek yang tidak kosong. */
    protected function readJsonBody(): array {
        try {
            $input = $this->getJsonInput(); // JSON rusak => 400 langsung dari core/Controller
        } catch (TypeError $e) {
            $input = null;                  // JSON valid tetapi bukan objek (mis. "abc" atau 123)
        }
        if (!is_array($input) || $input === []) {
            throw new ApiException('Data JSON tidak valid atau kosong', 400);
        }
        return $input;
    }

    /** ID dari URL harus bilangan bulat positif. */
    protected function requireId($id): int {
        if (!is_numeric($id) || (int)$id < 1 || (string)(int)$id !== (string)$id) {
            throw new ApiException('ID tidak valid', 400);
        }
        return (int)$id;
    }

    protected function respondFailure(Throwable $e): void {
        if ($e instanceof ApiException) {
            $this->error($e->getMessage(), $e->getHttpCode());
        }
        error_log('[API] ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
        $message = 'Terjadi kesalahan pada server';
        if (Config::$DEBUG_MODE) {
            $message .= ': ' . $e->getMessage();
        }
        $this->error($message, 500);
    }
}
