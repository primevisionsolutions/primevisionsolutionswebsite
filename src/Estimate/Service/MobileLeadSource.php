<?php

declare(strict_types=1);

namespace App\Estimate\Service;

use App\Content\Contract\ContentReaderInterface;
use App\Core\Http\Request;
use App\Estimate\Contract\WorkshopSourceInterface;
use App\Estimate\Dto\MobileEstimateInput;
use App\Estimate\Dto\MobileEstimateResult;
use App\Estimate\Dto\WorkshopLeadInput;
use App\Lead\Contract\LeadSource;

/**
 * Relit les choix du simulateur mobile et recalcule l'estimation jointe à la demande. Aucun montant reçu n'est utilisé.
 */
final class MobileLeadSource implements WorkshopSourceInterface
{
    private const int APP_NAME_MAX = 40;

    public function __construct(
        private readonly MobileEstimateCalculator $calculator,
        private readonly MobileEstimateFormatter $formatter,
        private readonly ContentReaderInterface $content,
    ) {
    }

    public function source(): LeadSource
    {
        return LeadSource::MobileSim;
    }

    public function returnUrl(): string
    {
        return '/simulateur-mobile#devis';
    }

    public function read(Request $request): ?WorkshopLeadInput
    {
        $idea = $this->choice($request, 'idee', array_keys(MobileEstimateSettings::IDEAS));
        $tier = $this->choice($request, 'taille', array_keys(MobileEstimateSettings::TIERS));
        $color = $this->choice($request, 'couleur', MobileEstimateSettings::COLORS);
        if ($idea === null || $tier === null || $color === null) {
            return null;
        }

        $rawFeatures = $request->post('fonctions');
        $features = is_array($rawFeatures) ? array_values(array_intersect(MobileEstimateSettings::FEATURES, array_filter($rawFeatures, is_string(...)))) : [];

        $result = $this->calculator->calculate(new MobileEstimateInput(
            idea: $idea,
            tier: $tier,
            features: $features,
            ios: $request->post('iphone') === '1',
            android: $request->post('android') === '1',
            native: $request->post('natif') === '1',
            publish: $request->post('publication') === '1',
            color: $color,
            dark: $request->post('sombre') === '1',
            appName: $this->appName($request->post('application')),
        ));

        return new WorkshopLeadInput(
            serviceCode: 'mobile',
            details: $result->toDetailsArray(),
            summary: $this->summaryLines($result),
            noteLabel: $this->label('note_visiteur'),
        );
    }

    /** @return list<string> */
    private function summaryLines(MobileEstimateResult $result): array
    {
        $input = $result->input;
        $color = $this->content->text(MobileEstimateSettings::PAGE . '.telephone.couleur_' . $input->color, 'fr');

        return [
            $this->label('titre'),
            $this->label('application') . ' : ' . $result->appName . ', ' . mb_strtolower($result->ideaName, 'UTF-8'),
            $this->label('taille') . ' : ' . $result->tierName,
            $this->label('technique') . ' : ' . $this->formatter->technique($input, 'fr')['name'],
            $this->label('fonctions') . ' : ' . ($result->featureNames !== [] ? implode(', ', $result->featureNames) : $this->label('aucune')),
            $this->label('publication') . ' : ' . $this->label($input->publish ? 'oui' : 'non'),
            $this->label('apparence') . ' : ' . $color . ', ' . $this->label($input->dark ? 'sombre' : 'clair'),
            $this->label('fourchette') . ' : ' . $this->formatter->range($result, 'fr'),
            $this->label('delai') . ' : ' . $this->formatter->delay($result, 'fr'),
        ];
    }

    private function label(string $field): string
    {
        return $this->content->text('emails.application_resume.' . $field, 'fr');
    }

    /** @param list<string> $allowed */
    private function choice(Request $request, string $field, array $allowed): ?string
    {
        $value = $request->post($field);

        return is_string($value) && in_array($value, $allowed, true) ? $value : null;
    }

    private function appName(mixed $raw): string
    {
        $clean = is_string($raw) ? trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $raw)) : '';

        return trim(mb_substr($clean, 0, self::APP_NAME_MAX, 'UTF-8'));
    }
}
