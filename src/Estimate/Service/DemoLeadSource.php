<?php

declare(strict_types=1);

namespace App\Estimate\Service;

use App\Content\Contract\ContentReaderInterface;
use App\Core\Http\Request;
use App\Estimate\Contract\WorkshopSourceInterface;
use App\Estimate\Dto\WorkshopLeadInput;
use App\Lead\Contract\LeadSource;

/**
 * Relit le métier choisi dans la demande envoyée depuis la démonstration IA.
 * La conversation jouée n'est jamais transmise : c'est un exemple, pas le projet du visiteur.
 */
final class DemoLeadSource implements WorkshopSourceInterface
{
    public function __construct(
        private readonly DemoTrades $trades,
        private readonly ContentReaderInterface $content,
    ) {
    }

    public function source(): LeadSource
    {
        return LeadSource::DemoIa;
    }

    public function returnUrl(): string
    {
        return '/demo-ia#devis';
    }

    public function read(Request $request): ?WorkshopLeadInput
    {
        $code = $request->post('metier');
        $choices = $this->trades->formChoices('fr');
        if (!is_string($code) || !isset($choices[$code])) {
            return null;
        }

        return new WorkshopLeadInput(
            serviceCode: 'ai',
            details: ['trade' => $code],
            summary: [$this->label('titre'), $this->label('metier') . ' : ' . $choices[$code]],
            noteLabel: $this->label('note_visiteur'),
        );
    }

    private function label(string $field): string
    {
        return $this->content->text('emails.demo_resume.' . $field, 'fr');
    }
}
