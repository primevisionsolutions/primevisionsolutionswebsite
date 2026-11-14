<?php

declare(strict_types=1);

namespace App\Http\Cache;

/**
 * État HTTP courant de PHP (statut, en-têtes déjà émis, session), lu au moment de mettre une page en cache.
 * Les vues historiques émettent encore leurs en-têtes avec header() : cet état fait donc foi.
 */
interface HeaderState
{
    public function status(): int;

    /** @return list<string> en-têtes « Nom: valeur » déjà positionnés */
    public function headers(): array;

    public function sessionActive(): bool;

    public function headersSent(): bool;
}
