<?php

declare(strict_types=1);

namespace App\Estimate\Service;

use App\Content\Contract\ContentReaderInterface;
use App\Core\Http\Request;
use App\Estimate\Contract\WorkshopSourceInterface;
use App\Estimate\Dto\StyleChoice;
use App\Estimate\Dto\WorkshopLeadInput;
use App\Lead\Contract\LeadSource;

/**
 * Relit le style choisi et reconstruit le résumé joint à la demande. Aucun texte de résumé reçu n'est utilisé.
 */
final class StyleLeadSource implements WorkshopSourceInterface
{
    public function __construct(
        private readonly StyleSettings $settings,
        private readonly StyleSummary $summary,
        private readonly ContentReaderInterface $content,
    ) {
    }

    public function source(): LeadSource
    {
        return LeadSource::StyleConfig;
    }

    public function returnUrl(): string
    {
        return '/configurateur-style#devis';
    }

    public function read(Request $request): ?WorkshopLeadInput
    {
        $activity = $this->choice($request, 'activite', array_keys(StyleSettings::ACTIVITIES));
        $mood = $this->choice($request, 'ambiance', StyleSettings::MOODS);
        $color = $this->choice($request, 'couleur', StyleSettings::COLORS);
        $character = $this->choice($request, 'caractere', StyleSettings::CHARACTERS);
        $layout = $this->choice($request, 'mise_en_page', StyleSettings::LAYOUTS);
        $projectType = $this->choice($request, 'type', array_keys(StyleSettings::PROJECT_TYPES));
        if ($activity === null || $mood === null || $color === null || $character === null || $layout === null || $projectType === null) {
            return null;
        }

        $rawContents = $request->post('contenus');
        $contents = is_array($rawContents) ? array_values(array_intersect(StyleSettings::CONTENTS, array_filter($rawContents, is_string(...)))) : [];
        $choice = new StyleChoice($activity, $mood, $color, $character, $layout, $contents, $this->brandName($request->post('enseigne')));

        return new WorkshopLeadInput(
            serviceCode: StyleSettings::PROJECT_TYPES[$projectType],
            details: [...$choice->toDetailsArray(), 'project_type' => $projectType],
            summary: [
                $this->label('titre'),
                $this->label('projet') . ' : ' . $this->settings->projectTypes('fr')[$projectType]['name'],
                $this->summary->sentence($choice, 'fr'),
            ],
            noteLabel: $this->label('note_visiteur'),
        );
    }

    private function label(string $field): string
    {
        return $this->content->text('emails.style_resume.' . $field, 'fr');
    }

    /** @param list<string> $allowed */
    private function choice(Request $request, string $field, array $allowed): ?string
    {
        $value = $request->post($field);

        return is_string($value) && in_array($value, $allowed, true) ? $value : null;
    }

    private function brandName(mixed $raw): string
    {
        $clean = is_string($raw) ? trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $raw)) : '';

        return trim(mb_substr($clean, 0, StyleSettings::BRAND_NAME_MAX, 'UTF-8'));
    }
}
