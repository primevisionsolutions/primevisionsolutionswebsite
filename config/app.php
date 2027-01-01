<?php

declare(strict_types=1);

use App\Account\Middleware\AccessMiddleware;
use App\Chatbot\Middleware\KnowledgeRefreshMiddleware;
use App\Core\Error\ErrorMiddleware;
use App\Core\Security\CsrfMiddleware;
use App\Core\Security\SecurityHeadersMiddleware;
use App\Core\Session\SessionMiddleware;
use App\Localization\Middleware\LocaleMiddleware;
use App\Seo\Middleware\PreviewRobotsMiddleware;
use App\Seo\Middleware\RedirectMiddleware;

return [
    'env' => ($_SERVER['APP_ENV'] ?? '') !== '' ? (string) $_SERVER['APP_ENV'] : 'production',
    'url' => $_SERVER['APP_URL'] ?? 'http://localhost',
    'secret' => $_SERVER['APP_SECRET'] ?? '',
    'release' => $_SERVER['APP_RELEASE'] ?? 'dev',
    // Reprise du site actuel ; à repousser avant cette date.
    'security_txt_expires' => '2027-11-01T00:00:00.000Z',
    'timezone' => 'Europe/Paris',
    'db' => [
        'host' => $_SERVER['DB_HOST'] ?? '127.0.0.1',
        'port' => (int) ($_SERVER['DB_PORT'] ?? 3306),
        'name' => $_SERVER['DB_NAME'] ?? '',
        'user' => $_SERVER['DB_USER'] ?? '',
        'password' => $_SERVER['DB_PASSWORD'] ?? '',
    ],
    'smtp' => [
        'host' => $_SERVER['SMTP_HOST'] ?? '',
        'port' => (int) ($_SERVER['SMTP_PORT'] ?? 587),
        'user' => $_SERVER['SMTP_USER'] ?? '',
        'password' => $_SERVER['SMTP_PASSWORD'] ?? '',
        'from' => $_SERVER['MAILER_FROM'] ?? '',
    ],
    'turnstile' => [
        'site_key' => $_SERVER['TURNSTILE_SITE_KEY'] ?? '',
        'secret' => $_SERVER['TURNSTILE_SECRET'] ?? '',
    ],
    'keys' => [
        'audit_signing' => $_SERVER['AUDIT_SIGNING_KEY'] ?? '',
        'totp_encryption' => $_SERVER['TOTP_ENCRYPTION_KEY'] ?? '',
        'ai_encryption' => $_SERVER['AI_ENCRYPTION_KEY'] ?? '',
    ],
    'paths' => [
        'config' => 'config',
        'migrations' => 'migrations',
        'public' => 'public',
        'templates' => 'templates',
        'translations' => 'translations',
        'cache' => 'var/cache',
        'logs' => 'var/log',
        'sessions' => 'var/sessions',
        'cv_storage' => 'var/storage/cv',
    ],
    'middlewares' => [
        SecurityHeadersMiddleware::class,
        ErrorMiddleware::class,
        RedirectMiddleware::class,
        PreviewRobotsMiddleware::class,
        SessionMiddleware::class,
        LocaleMiddleware::class,
        AccessMiddleware::class,
        CsrfMiddleware::class,
        KnowledgeRefreshMiddleware::class,
    ],
];
