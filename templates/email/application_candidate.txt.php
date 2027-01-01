<?php

declare(strict_types=1);

/**
 * Gabarit texte brut de confirmation envoyée au candidat.
 * Variables : $body, $footer.
 */
return implode("\n\n", array_filter([$body, $footer], static fn (string $part): bool => $part !== ''));
