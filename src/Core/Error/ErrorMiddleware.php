<?php

declare(strict_types=1);

namespace App\Core\Error;

use App\Core\Http\HttpException;
use App\Core\Http\MiddlewareInterface;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Log\Logger;
use Closure;
use Throwable;

/**
 * Intercepte les exceptions et affiche un message sobre en production ou détaillé en local.
 */
final class ErrorMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly Logger $logger,
        private readonly string $env,
    ) {
    }

    public function process(Request $request, Closure $next): Response
    {
        try {
            return $next($request);
        } catch (HttpException $exception) {
            return $this->handleHttpException($exception);
        } catch (Throwable $exception) {
            return $this->handleUnexpected($exception);
        }
    }

    private function handleHttpException(HttpException $exception): Response
    {
        $status = $exception->statusCode();
        if ($status >= 500) {
            $this->logger->error('Erreur HTTP serveur.', ['status' => $status]);
        }

        $message = $this->env === 'local'
            ? ($exception->getMessage() !== '' ? $exception->getMessage() : sprintf('Erreur %d', $status))
            : $this->publicStatusMessage($status);

        $response = Response::text($message, $status);
        foreach ($exception->headers() as $name => $value) {
            $response = $response->withHeader($name, $value);
        }

        return $response;
    }

    private function handleUnexpected(Throwable $exception): Response
    {
        $this->logger->error('Exception non gérée.', [
            'class' => $exception::class,
            'file' => basename($exception->getFile()),
            'line' => $exception->getLine(),
        ]);

        if ($this->env === 'local') {
            $detail = sprintf(
                "%s : %s\n%s:%d\n\n%s",
                $exception::class,
                $exception->getMessage(),
                $exception->getFile(),
                $exception->getLine(),
                $exception->getTraceAsString(),
            );

            return Response::text($detail, 500);
        }

        return Response::text('Une erreur interne est survenue.', 500);
    }

    private function publicStatusMessage(int $status): string
    {
        return match ($status) {
            403 => 'Accès refusé.',
            404 => 'Page introuvable.',
            405 => 'Méthode non autorisée.',
            default => 'Une erreur interne est survenue.',
        };
    }
}
