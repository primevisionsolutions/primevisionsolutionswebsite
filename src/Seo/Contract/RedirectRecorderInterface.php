<?php

declare(strict_types=1);

namespace App\Seo\Contract;

/**
 * Enregistre une redirection lorsqu'une adresse publique déjà publiée change.
 */
interface RedirectRecorderInterface
{
    public function record(string $fromPath, string $toPath, int $statusCode = 301): void;

    public function removeFromPath(string $fromPath): void;
}
