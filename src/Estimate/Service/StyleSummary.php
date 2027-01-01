<?php

declare(strict_types=1);

namespace App\Estimate\Service;

use App\Content\Contract\ContentReaderInterface;
use App\Estimate\Dto\StyleChoice;

/**
 * Écrit le style choisi en une phrase, dans la page comme dans la demande reçue par l'agence.
 */
final class StyleSummary
{
    public function __construct(
        private readonly StyleSettings $settings,
        private readonly ContentReaderInterface $content,
    ) {
    }

    public function sentence(StyleChoice $choice, string $locale): string
    {
        $activity = $this->settings->activities($locale)[$choice->activity] ?? [];
        $contents = array_intersect_key($this->settings->contents($locale), array_flip($choice->contents));
        $names = implode(', ', array_column($contents, 'name'));

        return strtr($this->content->text(StyleSettings::PAGE . '.demande.resume', $locale), [
            '{entreprise}' => $choice->brandName !== '' ? $choice->brandName : ($activity['entreprise'] ?? ''),
            '{activite}' => mb_strtolower($activity['nom'] ?? '', 'UTF-8'),
            '{ambiance}' => $this->settings->moods($locale)[$choice->mood]['name'] ?? '',
            '{couleur}' => $this->settings->colors($locale)[$choice->color]['name'] ?? '',
            '{caractere}' => $this->settings->characters($locale)[$choice->character]['name'] ?? '',
            '{mise_en_page}' => $this->settings->layouts($locale)[$choice->layout]['name'] ?? '',
            '{contenus}' => $names !== '' ? $names : $this->content->text(StyleSettings::PAGE . '.demande.resume_simple', $locale),
        ]);
    }
}
