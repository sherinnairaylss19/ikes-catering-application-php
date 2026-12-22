<?php
/**
 * Mengirim notifikasi ke realtime-websocket-server: POST {Config::$WS_NOTIFY_URL}
 * dengan body {"event": "...", "data": {...}}; server menyiarkannya ke semua client WebSocket.
 *
 * Sifat: best-effort dan tidak pernah melempar error.
 *  - Server WS mati: koneksi ditolak seketika, CRUD tetap sukses, kegagalan hanya dicatat di error log.
 *  - Server WS lambat / tidak terjangkau: dibatasi Config::$WS_NOTIFY_TIMEOUT (default 0,3 detik)
 *    untuk connect dan 0,3 detik untuk menunggu balasan.
 */
class RealtimeNotifier {
    public static function notify(string $event, array $data = []): bool {
        try {
            if (!Config::$WS_NOTIFY_ENABLED) {
                return false;
            }
            $payload = json_encode(['event' => $event, 'data' => $data], JSON_UNESCAPED_UNICODE);
            if ($payload === false) {
                error_log("[RealtimeNotifier] payload '$event' gagal di-encode ke JSON");
                return false;
            }

            $parts = parse_url(Config::$WS_NOTIFY_URL);
            if (!is_array($parts) || ($parts['scheme'] ?? '') !== 'http' || empty($parts['host'])) {
                error_log('[RealtimeNotifier] Config::$WS_NOTIFY_URL harus berbentuk http://host:port/path');
                return false;
            }
            $host = $parts['host'];
            $port = $parts['port'] ?? 80;
            $path = ($parts['path'] ?? '/') . (isset($parts['query']) ? '?' . $parts['query'] : '');

            $timeout = max(0.05, (float)Config::$WS_NOTIFY_TIMEOUT);
            $errno = 0;
            $errstr = '';
            $socket = @stream_socket_client("tcp://{$host}:{$port}", $errno, $errstr, $timeout);
            if (!$socket) {
                error_log("[RealtimeNotifier] server WebSocket tidak dapat dihubungi ({$host}:{$port}): {$errstr}; event '{$event}' dilewati");
                return false;
            }

            $seconds = (int)floor($timeout);
            stream_set_timeout($socket, $seconds, (int)(($timeout - $seconds) * 1000000));

            $request = "POST {$path} HTTP/1.1\r\n"
                . "Host: {$host}:{$port}\r\n"
                . "Content-Type: application/json\r\n"
                . "Content-Length: " . strlen($payload) . "\r\n"
                . "Connection: close\r\n\r\n"
                . $payload;

            $ok = false;
            if (@fwrite($socket, $request) === strlen($request)) {
                $statusLine = @fgets($socket, 128);
                $ok = is_string($statusLine) && preg_match('#^HTTP/\d\.\d 2\d\d#', $statusLine) === 1;
            }
            @fclose($socket);

            if (!$ok) {
                error_log("[RealtimeNotifier] server WebSocket tidak membalas sukses untuk event '{$event}'");
            }
            return $ok;
        } catch (Throwable $e) {
            error_log('[RealtimeNotifier] ' . $e->getMessage());
            return false;
        }
    }
}
