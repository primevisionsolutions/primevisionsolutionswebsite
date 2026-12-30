<?php

declare(strict_types=1);

namespace App\Seo\Service;

use App\Seo\Contract\RedirectRecorderInterface;
use App\Seo\Repository\RedirectRepository;

/**
 * Maintient des redirections directes sans chaîne ni boucle lorsqu'une adresse publiée change.
 */
final class RedirectRecorder implements RedirectRecorderInterface
{
    public function __construct(
        private readonly RedirectRepository $repository,
    ) {
    }

    public function record(string $fromPath, string $toPath, int $statusCode = 301): void
    {
        $from = $this->normalize($fromPath);
        $to = $this->normalize($toPath);

        if ($from === '' || $to === '' || $from === $to) {
            return;
        }

        // Revenir à une ancienne adresse supprime la redirection devenue inutile.
        $this->repository->deleteByFromPath($to);
        // Évite toute chaîne : A -> B puis B -> C devient A -> C.
        $this->repository->repointToPath($from, $to);
        $this->repository->upsert($from, $to, $statusCode);
    }

    public function removeFromPath(string $fromPath): void
    {
        $normalized = $this->normalize($fromPath);
        if ($normalized === '') {
            return;
        }

        $this->repository->deleteByFromPath($normalized);
    }

    private function normalize(string $path): string
    {
        $trimmed = trim($path);
        if ($trimmed === '') {
            return '';
        }

        $prefixed = '/' . ltrim($trimmed, '/');

        return $prefixed !== '/' ? rtrim($prefixed, '/') : '/';
    }
}
