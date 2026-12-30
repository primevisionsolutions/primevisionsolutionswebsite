<?php

declare(strict_types=1);

namespace App\Lead\Repository;

use App\Core\Database\Database;
use App\Lead\Contract\LeadSource;
use App\Lead\Entity\Lead;
use App\Lead\Enum\LeadStatus;

/**
 * Lit et écrit les demandes de devis dans la table lead via des requêtes préparées.
 */
final class LeadRepository
{
    public const int PER_PAGE = 50;

    public function __construct(
        private readonly Database $database,
    ) {
    }

    public function findById(int $id): ?Lead
    {
        $row = $this->database->fetchOne('SELECT * FROM `lead` WHERE id = :id LIMIT 1', ['id' => $id]);

        return $row !== null ? $this->hydrate($row) : null;
    }

    public function referenceExists(string $reference): bool
    {
        $row = $this->database->fetchOne(
            'SELECT 1 FROM `lead` WHERE reference = :reference LIMIT 1',
            ['reference' => $reference],
        );

        return $row !== null;
    }

    /**
     * @param list<string> $matchedServices
     * @return list<Lead>
     */
    public function findPaginated(?LeadStatus $status, string $search, int $page, array $matchedServices = []): array
    {
        [$where, $params] = $this->buildFilter($status, $search, $matchedServices);
        $params['limit'] = self::PER_PAGE;
        $params['offset'] = max(0, ($page - 1) * self::PER_PAGE);

        $rows = $this->database->fetchAll(
            'SELECT * FROM `lead`' . $where . ' ORDER BY created_at DESC, id DESC LIMIT :limit OFFSET :offset',
            $params,
        );

        return array_map(fn (array $row): Lead => $this->hydrate($row), $rows);
    }

    /**
     * @param list<string> $matchedServices
     */
    public function countFiltered(?LeadStatus $status, string $search, array $matchedServices = []): int
    {
        [$where, $params] = $this->buildFilter($status, $search, $matchedServices);
        $row = $this->database->fetchOne('SELECT COUNT(*) AS total FROM `lead`' . $where, $params);

        return (int) ($row['total'] ?? 0);
    }

    /**
     * @param list<string> $matchedServices
     * @return list<Lead>
     */
    public function findAllFiltered(?LeadStatus $status, string $search, array $matchedServices = []): array
    {
        [$where, $params] = $this->buildFilter($status, $search, $matchedServices);
        $rows = $this->database->fetchAll(
            'SELECT * FROM `lead`' . $where . ' ORDER BY created_at DESC, id DESC',
            $params,
        );

        return array_map(fn (array $row): Lead => $this->hydrate($row), $rows);
    }

    /**
     * @param array<string, mixed> $details
     */
    public function insert(
        string $reference,
        LeadSource $source,
        ?string $serviceCode,
        string $name,
        string $email,
        ?string $phone,
        ?string $company,
        string $message,
        array $details,
        string $consentAtUtc,
        string $locale,
    ): int {
        $this->database->execute(
            'INSERT INTO `lead`
             (reference, source, service_code, name, email, phone, company, message, details, status, mail_sent, consent_at, locale, created_at, updated_at)
             VALUES (:reference, :source, :service_code, :name, :email, :phone, :company, :message, :details, :status, 0, :consent_at, :locale, UTC_TIMESTAMP(), UTC_TIMESTAMP())',
            [
                'reference' => $reference,
                'source' => $source->value,
                'service_code' => $serviceCode,
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
                'company' => $company,
                'message' => $message,
                'details' => json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}',
                'status' => LeadStatus::New->value,
                'consent_at' => $consentAtUtc,
                'locale' => $locale,
            ],
        );

        return $this->database->lastInsertId();
    }

    public function markMailSent(int $id, bool $sent): void
    {
        $this->database->execute(
            'UPDATE `lead` SET mail_sent = :sent, updated_at = UTC_TIMESTAMP() WHERE id = :id',
            ['id' => $id, 'sent' => $sent ? 1 : 0],
        );
    }

    public function updateStatusAndNotes(int $id, LeadStatus $status, ?string $notes = null): void
    {
        if ($notes === null) {
            $this->database->execute(
                'UPDATE `lead` SET status = :status, updated_at = UTC_TIMESTAMP() WHERE id = :id',
                ['id' => $id, 'status' => $status->value],
            );

            return;
        }

        $this->database->execute(
            'UPDATE `lead` SET status = :status, internal_notes = :notes, updated_at = UTC_TIMESTAMP() WHERE id = :id',
            ['id' => $id, 'status' => $status->value, 'notes' => mb_substr($notes, 0, 2000, 'UTF-8')],
        );
    }

    public function updateNotes(int $id, string $notes): void
    {
        $this->database->execute(
            'UPDATE `lead` SET internal_notes = :notes, updated_at = UTC_TIMESTAMP() WHERE id = :id',
            ['id' => $id, 'notes' => mb_substr($notes, 0, 2000, 'UTF-8')],
        );
    }

    /**
     * @param list<string> $matchedServices
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function buildFilter(?LeadStatus $status, string $search, array $matchedServices): array
    {
        $conditions = [];
        $params = [];

        if ($status !== null) {
            $conditions[] = 'status = :status';
            $params['status'] = $status->value;
        }

        $trimmed = trim($search);
        if ($trimmed !== '') {
            $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($trimmed, 'UTF-8'));
            $term = '%' . $escaped . '%';
            $or = [
                'LOWER(name) LIKE :q_name ESCAPE \'!\'',
                'LOWER(COALESCE(company, \'\')) LIKE :q_company ESCAPE \'!\'',
                'LOWER(email) LIKE :q_email ESCAPE \'!\'',
                'LOWER(COALESCE(service_code, \'\')) LIKE :q_service ESCAPE \'!\'',
                'LOWER(message) LIKE :q_message ESCAPE \'!\'',
            ];
            $params['q_name'] = $term;
            $params['q_company'] = $term;
            $params['q_email'] = $term;
            $params['q_service'] = $term;
            $params['q_message'] = $term;

            foreach (array_values($matchedServices) as $index => $code) {
                $key = 'svc_' . $index;
                $or[] = 'service_code = :' . $key;
                $params[$key] = $code;
            }

            $conditions[] = '(' . implode(' OR ', $or) . ')';
        }

        return [$conditions !== [] ? ' WHERE ' . implode(' AND ', $conditions) : '', $params];
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): Lead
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
