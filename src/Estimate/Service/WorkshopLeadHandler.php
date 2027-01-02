<?php

declare(strict_types=1);

namespace App\Estimate\Service;

use App\Content\Contract\ContentReaderInterface;
use App\Content\Contract\TokenReplacerInterface;
use App\Core\Form\FormResult;
use App\Core\Http\Request;
use App\Estimate\Contract\WorkshopSourceInterface;
use App\Estimate\Dto\WorkshopLeadInput;
use App\Estimate\Form\EstimateLeadForm;
use App\Lead\Contract\LeadInput;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Valide une demande venue d'un outil interactif et la transforme en demande de devis.
 *
 * Un nouvel outil s'ajoute par une classe WorkshopSourceInterface déclarée dans EstimateModule.
 */
final class WorkshopLeadHandler
{
    /**
     * @param list<WorkshopSourceInterface> $sources
     */
    public function __construct(
        private readonly array $sources,
        private readonly EstimateLeadForm $form,
        private readonly ContentReaderInterface $content,
        private readonly TokenReplacerInterface $tokens,
    ) {
    }

    public function findSource(Request $request): ?WorkshopSourceInterface
    {
        $code = $request->post('source');
        foreach ($this->sources as $source) {
            if ($source->source()->value === $code) {
                return $source;
            }
        }

        return null;
    }

    public function handle(Request $request, WorkshopSourceInterface $source, string $locale): FormResult
    {
        $values = $this->form->read($request);
        $errors = $this->form->validate($values);
        if ($errors !== []) {
            return FormResult::invalid($errors, $values);
        }

        $selection = $source->read($request);
        if ($selection === null) {
            return FormResult::invalid(['source' => $this->tokens->replace($this->content->text('formulaires.erreurs.echec_envoi', $locale))], $values);
        }

        return FormResult::valid(new LeadInput(
            source: $source->source(),
            name: $values['nom'],
            email: $values['email'],
            phone: $values['tel'] !== '' ? $values['tel'] : null,
            company: $values['entreprise'] !== '' ? $values['entreprise'] : null,
            message: $this->buildMessage($selection, $values['note']),
            serviceCode: $selection->serviceCode,
            details: $selection->details,
            consentAt: new DateTimeImmutable('now', new DateTimeZone('UTC')),
            locale: $locale,
        ));
    }

    private function buildMessage(WorkshopLeadInput $selection, string $note): string
    {
        $lines = $selection->summary;
        if ($note !== '') {
            array_push($lines, '', $selection->noteLabel . ' : ' . $note);
        }

        return implode("\n", $lines);
    }
}
