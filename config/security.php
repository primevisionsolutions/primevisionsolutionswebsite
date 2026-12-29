<?php

declare(strict_types=1);

return [
    'hsts' => true,
    'hsts_value' => 'max-age=63072000; includeSubDomains; preload',
    'csp' => [
        'default-src' => ["'self'"],
        'script-src' => ["'self'", 'https://challenges.cloudflare.com'],
        'style-src' => ["'self'"],
        'font-src' => ["'self'"],
        'img-src' => ["'self'", 'data:', 'https:'],
        'connect-src' => ["'self'", 'https://challenges.cloudflare.com'],
        'frame-src' => ['https://challenges.cloudflare.com'],
        'object-src' => ["'none'"],
        'base-uri' => ["'self'"],
        'form-action' => ["'self'"],
        'frame-ancestors' => ["'none'"],
        'upgrade-insecure-requests' => [],
    ],
    'permissions' => 'camera=(), microphone=(), geolocation=(), payment=()',
    'referrer_policy' => 'strict-origin-when-cross-origin',
    'frame_options' => 'DENY',
];
