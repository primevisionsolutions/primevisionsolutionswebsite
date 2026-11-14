<?php

declare(strict_types=1);

namespace App\Http\Session;

use Closure;

/**
 * Session PHP native, démarrée avec les réglages durcis du projet (src/Core/session.php).
 */
final class NativeSession implements Session
{
    /**
     * @param Closure(): void $starter démarre la session (pvs_session_start)
     */
    public function __construct(private readonly Closure $starter) {}

    public function start(): void
    {
        ($this->starter)();
    }

    public function isActive(): bool
    {
        return session_status() === PHP_SESSION_ACTIVE;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public function clear(): void
    {
        $_SESSION = [];
    }

    public function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public function pull(string $key, mixed $default = null): mixed
    {
        $value = $_SESSION[$key] ?? $default;
        unset($_SESSION[$key]);

        return $value;
    }
}
