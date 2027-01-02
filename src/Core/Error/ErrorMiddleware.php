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
 * Intercepte les exceptions : page du site pour un visiteur, texte court ailleurs, détail des pannes en local.
 */
final class ErrorMiddleware implements MiddlewareInterface
{
    /** @var list<string> Fichiers statiques et dashboard : une page du site n'y aurait pas de sens. */
    private const array PLAIN_TEXT_PREFIXES = ['/assets/', '/media/', '/admin'];

    /**
     * @param Closure(): ErrorPageInterface $errorPage construite seulement en cas d'erreur
     */
    public function __construct(
        private readonly Logger $logger,
        private readonly string $env,
        private readonly Closure $errorPage,
    ) {
    }

    public function process(Request $request, Closure $next): Response
    {
        try {
            return $next($request);
        } catch (HttpException $exception) {
            return $this->handleHttpException($request, $exception);
        } catch (Throwable $exception) {
            return $this->handleUnexpected($request, $exception);
        }
    }

    private function handleHttpException(Request $request, HttpException $exception): Response
    {
        $status = $exception->statusCode();
        if ($status >= 500) {
            $this->logger->error('Erreur HTTP serveur.', ['status' => $status]);
        }

        $message = $this->env === 'local'
            ? ($exception->getMessage() !== '' ? $exception->getMessage() : sprintf('Erreur %d', $status))
            : $this->publicStatusMessage($status);

        $response = ($status === 404 || $status >= 500 ? $this->renderPage($request, $status) : null)
            ?? Response::text($message, $status);
        foreach ($exception->headers() as $name => $value) {
            $response = $response->withHeader($name, $value);
        }

        return $response;
    }

    private function handleUnexpected(Request $request, Throwable $exception): Response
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

        return $this->renderPage($request, 500) ?? Response::text($this->publicStatusMessage(500), 500);
    }

    /**
     * Retourne null si la page ne convient pas ou ne peut pas être composée, base arrêtée par exemple.
     */
    private function renderPage(Request $request, int $status): ?Response
    {
        if (!in_array($request->method(), ['GET', 'HEAD'], true) || $request->isJson()) {
            return null;
        }
        foreach (self::PLAIN_TEXT_PREFIXES as $prefix) {
            if (str_starts_with($request->path(), $prefix)) {
                return null;
            }
        }

        try {
            return Response::html(($this->errorPage)()->render($request, $status), $status);
        } catch (Throwable $exception) {
            $this->logger->error('Page d’erreur impossible à composer.', ['class' => $exception::class]);

            return null;
        }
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
