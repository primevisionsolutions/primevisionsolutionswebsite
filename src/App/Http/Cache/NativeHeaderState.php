<?php

declare(strict_types=1);

namespace App\Http\Cache;

final class NativeHeaderState implements HeaderState
{
    public function status(): int
    {
        $code = http_response_code();

        return is_int($code) ? $code : 200;
    }

    public function headers(): array
    {
        return array_values(headers_list());
    }

    public function sessionActive(): bool
    {
        return session_status() === PHP_SESSION_ACTIVE;
    }

    public function headersSent(): bool
    {
        return headers_sent();
    }
}
