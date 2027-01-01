<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use RuntimeException;

/**
 * Démarre un serveur PHP intégré temporaire sur la base de test pour les flux HTTP complets (sessions, uploads CV).
 */
final class HttpTestServer
{
    /** @var resource|null */
    private $process = null;

    private string $baseUrl = '';

    private string $cookieFile = '';

    private string $errLogFile = '';

    public function start(): void
    {
        $port = $this->pickFreePort();
        $this->baseUrl = sprintf('http://127.0.0.1:%d', $port);
        $this->cookieFile = tempnam(sys_get_temp_dir(), 'pv_cookie_') ?: throw new RuntimeException('Cookie temp file impossible.');
        $this->errLogFile = tempnam(sys_get_temp_dir(), 'pv_srv_err_') ?: throw new RuntimeException('Log temp file impossible.');
        $root = dirname(__DIR__, 2);
        $router = $root . '/public/index.php';
        $dbName = (string) ($_SERVER['DB_NAME'] ?? getenv('DB_NAME'));

        $systemEnv = getenv();
        $env = array_merge(is_array($systemEnv) ? $systemEnv : [], $_ENV, [
            'APP_ENV' => 'local',
            'APP_URL' => $this->baseUrl,
            'APP_SECRET' => (string) ($_SERVER['APP_SECRET'] ?? bin2hex(random_bytes(32))),
            'AUDIT_SIGNING_KEY' => (string) ($_SERVER['AUDIT_SIGNING_KEY'] ?? bin2hex(random_bytes(32))),
            'TOTP_ENCRYPTION_KEY' => (string) ($_SERVER['TOTP_ENCRYPTION_KEY'] ?? bin2hex(random_bytes(32))),
            'DB_HOST' => (string) ($_SERVER['DB_HOST'] ?? '127.0.0.1'),
            'DB_PORT' => (string) ($_SERVER['DB_PORT'] ?? '3306'),
            'DB_NAME' => $dbName,
            'DB_USER' => (string) ($_SERVER['DB_USER'] ?? 'root'),
            'DB_PASSWORD' => (string) ($_SERVER['DB_PASSWORD'] ?? ''),
            'SMTP_HOST' => '127.0.0.1',
            'SMTP_PORT' => '1025',
            'MAILER_FROM' => 'test@example.invalid',
            'TURNSTILE_SITE_KEY' => '',
            'TURNSTILE_SECRET' => '',
        ]);

        $nullDevice = DIRECTORY_SEPARATOR === '\\' ? 'NUL' : '/dev/null';
        $pipes = [];
        $cmd = [PHP_BINARY, '-S', '127.0.0.1:' . $port, '-t', $root . '/public', $router];
        $proc = proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['file', $nullDevice, 'w'], 2 => ['file', $this->errLogFile, 'w']], $pipes, $root, $env);
        if (!is_resource($proc)) {
            throw new RuntimeException('Impossible de démarrer php -S.');
        }
        $this->process = $proc;
        fclose($pipes[0]);

        $this->waitUntilReady($port);
    }

    public function stop(): void
    {
        if (is_resource($this->process)) {
            proc_terminate($this->process);
            proc_close($this->process);
            $this->process = null;
        }
        if ($this->cookieFile !== '' && is_file($this->cookieFile)) {
            @unlink($this->cookieFile);
        }
        if ($this->errLogFile !== '' && is_file($this->errLogFile)) {
            @unlink($this->errLogFile);
        }
    }

    public function resetCookies(): void
    {
        if ($this->cookieFile !== '') {
            file_put_contents($this->cookieFile, '');
        }
    }

    /**
     * @param array<string, mixed> $post
     * @return array{status: int, headers: array<string, string>, body: string}
     */
    public function request(string $method, string $path, array $post = [], bool $multipart = false): array
    {
        $ch = curl_init($this->baseUrl . $path);
        if ($ch === false) {
            throw new RuntimeException('cURL indisponible.');
        }
        $headers = [];
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => strtoupper($method),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_COOKIEJAR => $this->cookieFile,
            CURLOPT_COOKIEFILE => $this->cookieFile,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_HEADERFUNCTION => static function (mixed $curl, string $line) use (&$headers): int {
                $pos = strpos($line, ':');
                if ($pos !== false) {
                    $headers[strtolower(trim(substr($line, 0, $pos)))] = trim(substr($line, $pos + 1));
                }

                return strlen($line);
            },
        ]);
        if ($post !== []) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $multipart ? $post : http_build_query($post));
        }
        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        if (!is_string($body)) {
            throw new RuntimeException('Échec HTTP vers le serveur de test : ' . curl_error($ch));
        }

        return ['status' => $status, 'headers' => $headers, 'body' => $body];
    }

    public function extractCsrfToken(string $html, string $formName): string
    {
        $pattern = sprintf(
            '/<input[^>]*name="_form"[^>]*value="%s"[^>]*>\s*<input[^>]*name="_token"[^>]*value="([^"]+)"/i',
            preg_quote($formName, '/'),
        );
        if (preg_match($pattern, $html, $m) === 1) {
            return html_entity_decode($m[1], ENT_QUOTES, 'UTF-8');
        }
        if (preg_match('/name="_token"[^>]*value="([^"]+)"/i', $html, $m) === 1) {
            return html_entity_decode($m[1], ENT_QUOTES, 'UTF-8');
        }

        return '';
    }

    private function pickFreePort(): int
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
        if ($socket === false) {
            throw new RuntimeException('Port libre introuvable : ' . $errstr);
        }
        $name = (string) stream_socket_get_name($socket, false);
        fclose($socket);

        return (int) substr($name, (int) strrpos($name, ':') + 1);
    }

    private function waitUntilReady(int $port): void
    {
        $deadline = microtime(true) + 5.0;
        while (microtime(true) < $deadline) {
            $conn = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.2);
            if (is_resource($conn)) {
                fclose($conn);

                return;
            }
            usleep(50_000);
        }
        $err = $this->errLogFile !== '' && is_file($this->errLogFile) ? (string) file_get_contents($this->errLogFile) : '';
        throw new RuntimeException('Le serveur php -S ne répond pas sur le port ' . $port . ($err !== '' ? ' : ' . trim($err) : ''));
    }
}
