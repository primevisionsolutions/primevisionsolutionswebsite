<?php

declare(strict_types=1);

namespace App\Lead\Dto;

use App\Lead\Contract\LeadInput;
use App\Lead\Contract\LeadSource;
use App\Lead\Enum\BudgetRange;
use App\Lead\Enum\Deadline;
use App\Lead\Enum\ProjectType;
use DateTimeImmutable;

/**
 * Demande validée de la page Contact : service, projet et coordonnées du visiteur.
 */
final readonly class ContactRequest
{
    public function __construct(
        public string $serviceCode,
        public string $offer,
        public string $message,
        public ProjectType $type,
        public BudgetRange $budget,
        public Deadline $deadline,
        public string $site,
        public string $name,
        public string $company,
        public string $email,
        public string $phone,
    ) {
    }

    public function toLeadInput(DateTimeImmutable $consentAt, string $locale): LeadInput
    {
        $details = [
            'type' => $this->type->value,
            'budget' => $this->budget->value,
            'delai' => $this->deadline->value,
        ];
        if ($this->site !== '') {
            $details['site'] = $this->site;
        }
        if ($this->offer !== '') {
            $details['offre'] = $this->offer;
        }

        return new LeadInput(
            source: LeadSource::Contact,
            name: $this->name,
            email: $this->email,
            phone: $this->phone !== '' ? $this->phone : null,
            company: $this->company !== '' ? $this->company : null,
            message: $this->message,
            serviceCode: $this->serviceCode,
            details: $details,
            consentAt: $consentAt,
            locale: $locale,
        );
    }
}
