<?php

declare(strict_types=1);

use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Kernel;
use App\Core\Log\Logger;

$projectRoot = dirname(__DIR__);
require $projectRoot . '/vendor/autoload.php';

try {
    $kernel = new Kernel($projectRoot);
    $response = $kernel->handle(Request::fromGlobals());
    $response->send();
} catch (Throwable $exception) {
    $logDir = $projectRoot . '/var/log';
    try {
        (new Logger($logDir))->error('Erreur fatale au démarrage.', [
            'class' => $exception::class,
            'file' => basename($exception->getFile()),
            'line' => $exception->getLine(),
        ]);
    } catch (Throwable) {
        error_log(sprintf('Erreur fatale au démarrage : %s', $exception::class));
    }

    $env = (string) ($_SERVER['APP_ENV'] ?? 'production');
    $message = $env === 'local'
        ? sprintf("%s : %s\n%s:%d\n\n%s", $exception::class, $exception->getMessage(), $exception->getFile(), $exception->getLine(), $exception->getTraceAsString())
        : 'Une erreur interne est survenue.';

    Response::text($message, 500)->send();
}
