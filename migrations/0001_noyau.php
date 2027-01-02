<?php

declare(strict_types=1);

return [
    'CREATE TABLE IF NOT EXISTS rate_limit_hit (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        limiter VARCHAR(100) NOT NULL,
        key_hash CHAR(64) NOT NULL,
        created_at INT UNSIGNED NOT NULL,
        INDEX idx_rate_limit_lookup (limiter, key_hash, created_at),
        INDEX idx_rate_limit_created (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
];
