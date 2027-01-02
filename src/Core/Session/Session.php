<?php

declare(strict_types=1);

namespace App\Core\Session;

/**
 * Encapsule la session PHP avec stockage dédié, mode strict et messages flash uniques.
 */
final class Session
{
    private bool $started = false;

    public function __construct(
        private readonly string $savePath,
    ) {
    }

    public function start(bool $isHttps): void
    {
        if ($this->started || session_status() === PHP_SESSION_ACTIVE) {
            $this->started = true;

            return;
        }

        if (!is_dir($this->savePath)) {
            mkdir($this->savePath, 0750, true);
        }

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.gc_maxlifetime', '7200');
        session_save_path($this->savePath);
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
        $this->started = true;
    }

    public function id(): string
    {
        $id = session_id();

        return $id === false ? '' : $id;
    }

    public function regenerate(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public function flash(string $key, mixed $value): void
    {
        $_SESSION['_flash'][$key] = $value;
    }

    public function consumeFlash(string $key, mixed $default = null): mixed
    {
        $value = $_SESSION['_flash'][$key] ?? $default;
        unset($_SESSION['_flash'][$key]);

        return $value;
    }

    /** Libère le verrou du fichier de session avant un long appel externe ; plus rien n'y est écrit ensuite. */
    public function close(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            session_write_close();
        }
        $this->started = false;
    }

    public function destroy(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }
        $_SESSION = [];
        session_destroy();
        $this->started = false;
    }
}
