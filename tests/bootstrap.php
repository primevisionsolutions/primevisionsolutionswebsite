<?php

declare(strict_types=1);

use App\Core\Database\Database;
use App\Core\Database\Migrator;

require dirname(__DIR__) . '/vendor/autoload.php';

App\Tests\Support\Fakes::declare();

// Lecture prioritaire depuis l'environnement du processus (aucune lecture de .env / .env.local).
$rawDbName = $_SERVER['DB_NAME'] ?? getenv('DB_NAME');
$dbName = is_string($rawDbName) ? trim($rawDbName) : '';

if ($dbName === '' || !str_ends_with($dbName, '_test')) {
    fwrite(
        STDERR,
        sprintf(
            "REFUS DE DÉMARRER : DB_NAME (%s) doit se terminer par _test pour protéger les autres bases.\n",
            $dbName === '' ? 'vide' : $dbName,
        ),
    );
    exit(1);
}

$defaults = [
    'APP_ENV' => 'local',
    'APP_URL' => 'http://localhost',
    'APP_RELEASE' => 'test',
    'APP_SECRET' => bin2hex(random_bytes(32)),
    'AUDIT_SIGNING_KEY' => bin2hex(random_bytes(32)),
    'TOTP_ENCRYPTION_KEY' => bin2hex(random_bytes(32)),
    'AI_ENCRYPTION_KEY' => bin2hex(random_bytes(32)),
    'DB_HOST' => '127.0.0.1',
    'DB_PORT' => '3306',
    'DB_NAME' => $dbName,
    'DB_USER' => 'root',
    'DB_PASSWORD' => '',
    'SMTP_HOST' => '127.0.0.1',
    'SMTP_PORT' => '1025',
    'SMTP_USER' => '',
    'SMTP_PASSWORD' => '',
    'MAILER_FROM' => 'test@example.invalid',
    'TURNSTILE_SITE_KEY' => '',
    'TURNSTILE_SECRET' => '',
];

foreach ($defaults as $key => $defaultValue) {
    $envValue = getenv($key);
    $hasServer = array_key_exists($key, $_SERVER);

    if (!$hasServer && $envValue !== false) {
        $_SERVER[$key] = $envValue;
        $_ENV[$key] = $envValue;
        continue;
    }

    if (!$hasServer) {
        $_SERVER[$key] = $defaultValue;
        $_ENV[$key] = $defaultValue;
        putenv($key . '=' . $defaultValue);
    } elseif (!array_key_exists($key, $_ENV)) {
        $_ENV[$key] = (string) $_SERVER[$key];
    }
}

$testDb = new Database(
    host: (string) $_SERVER['DB_HOST'],
    port: (int) $_SERVER['DB_PORT'],
    name: $dbName,
    user: (string) $_SERVER['DB_USER'],
    password: (string) $_SERVER['DB_PASSWORD'],
);
(new Migrator($testDb, dirname(__DIR__) . '/migrations'))->migrate();
