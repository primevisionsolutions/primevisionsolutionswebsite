<?php

declare(strict_types=1);

namespace App\Lead\Service;

use App\Core\Http\Request;
use App\Lead\Enum\BudgetRange;
use App\Lead\Enum\Deadline;
use App\Lead\Form\ContactRequestForm;

/**
 * Prépare le formulaire de contact d'après l'adresse : ?service=&offre=&budget=&delai=&msg=.
 */
final class ContactPrefill
{
    private const int MESSAGE_MAX = 1500;

    /**
     * Toute valeur hors liste est ignorée ; la formule et le message sont nettoyés puis tronqués.
     *
     * @return array<string, string|bool>
     */
    public function fromRequest(Request $request): array
    {
        $values = ContactRequestForm::emptyValues();

        $service = ContactRequestForm::cleanLine($request->query('service'));
        if (in_array($service, ContactRequestForm::SERVICE_CODES, true)) {
            $values['service'] = $service;
        }

        $values['budget'] = BudgetRange::fromInput(ContactRequestForm::cleanLine($request->query('budget')))->value;
        $values['delai'] = Deadline::fromInput(ContactRequestForm::cleanLine($request->query('delai')))->value;
        $values['offre'] = ContactRequestForm::cleanOffer($request->query('offre'));
        $values['message'] = mb_substr(
            ContactRequestForm::cleanMultiline($request->query('msg')),
            0,
            self::MESSAGE_MAX,
            'UTF-8',
        );

        return $values;
    }
}
