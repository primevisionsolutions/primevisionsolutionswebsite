<?php

declare(strict_types=1);

namespace App\Lead\Repository;

use App\Lead\Contract\LeadSource;
use App\Lead\Entity\Lead;
use App\Lead\Enum\LeadStatus;

/**
 * Transforme une ligne SQL de la table lead en entité Lead.
 */
final class LeadHydrator
{
    /**
     * @param array<string, mixed> $row
     */
    public function hydrate(array $row): Lead
    {
        $decodedDetails = json_decode((string) ($row['details'] ?? '{}'), true);

        return new Lead(
            id: (int) ($row['id'] ?? 0),
            reference: (string) ($row['reference'] ?? ''),
            source: LeadSource::tryFrom((string) ($row['source'] ?? '')) ?? LeadSource::Contact,
            serviceCode: isset($row['service_code']) && $row['service_code'] !== '' ? (string) $row['service_code'] : null,
            name: (string) ($row['name'] ?? ''),
            email: (string) ($row['email'] ?? ''),
            phone: isset($row['phone']) && $row['phone'] !== '' ? (string) $row['phone'] : null,
            company: isset($row['company']) && $row['company'] !== '' ? (string) $row['company'] : null,
            message: (string) ($row['message'] ?? ''),
            details: is_array($decodedDetails) ? $decodedDetails : [],
            status: LeadStatus::tryFrom((string) ($row['status'] ?? '')) ?? LeadStatus::New,
            internalNotes: isset($row['internal_notes']) ? (string) $row['internal_notes'] : null,
            mailSent: ((int) ($row['mail_sent'] ?? 0)) === 1,
            consentAt: (string) ($row['consent_at'] ?? ''),
            locale: (string) ($row['locale'] ?? 'fr'),
            createdAt: (string) ($row['created_at'] ?? ''),
            updatedAt: (string) ($row['updated_at'] ?? ''),
        );
    }
}
