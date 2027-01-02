<?php

declare(strict_types=1);

namespace App\Lead\Service;

use App\Lead\Contract\LeadInput;
use App\Lead\Contract\LeadReceipt;
use App\Lead\Contract\LeadRecorderInterface;
use App\Lead\Contract\LeadSource;
use App\Lead\Repository\LeadRepository;
use App\Shared\Reference\ReferenceGenerator;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Enregistre une demande en base avec une référence unique puis tente l'envoi de l'e-mail.
 */
final class LeadRecorder implements LeadRecorderInterface
{
    public function __construct(
        private readonly LeadRepository $leadRepository,
        private readonly LeadMailer $leadMailer,
        private readonly ReferenceGenerator $referenceGenerator,
    ) {
    }

    public function record(LeadInput $input): LeadReceipt
    {
        $prefix = $this->referencePrefix($input->source);
        $nowUtc = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $reference = $this->uniqueReference($prefix, $nowUtc);
        $consentUtc = $input->consentAt->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');

        $id = $this->leadRepository->insert(
            reference: $reference,
            source: $input->source,
            serviceCode: $input->serviceCode,
            name: $input->name,
            email: $input->email,
            phone: $input->phone,
            company: $input->company,
            message: $input->message,
            details: $input->details,
            consentAtUtc: $consentUtc,
            locale: $input->locale,
        );

        $lead = $this->leadRepository->findById($id);
        $mailSent = $lead !== null && $this->leadMailer->sendNotification($lead);
        $this->leadRepository->markMailSent($id, $mailSent);

        return new LeadReceipt($reference, $mailSent);
    }

    private function referencePrefix(LeadSource $source): string
    {
        return match ($source) {
            LeadSource::Estimate => 'EST',
            LeadSource::Audit => 'AUD',
            LeadSource::StyleConfig => 'STY',
            LeadSource::MobileSim => 'MOB',
            LeadSource::DemoIa => 'IA',
            default => 'DEV',
        };
    }

    private function uniqueReference(string $prefix, DateTimeImmutable $now): string
    {
        // Dix essais suffisent : au-delà, la contrainte d'unicité de la base refuserait l'enregistrement.
        $attempt = 0;
        do {
            $candidate = $this->referenceGenerator->generate($prefix, $now);
        } while ($this->leadRepository->referenceExists($candidate) && ++$attempt < 10);

        return $candidate;
    }
}
