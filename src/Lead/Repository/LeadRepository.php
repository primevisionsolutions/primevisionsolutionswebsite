<?php

declare(strict_types=1);

namespace App\Lead\Repository;

use App\Core\Database\Database;
use App\Lead\Contract\LeadSource;
use App\Lead\Contract\LeadStatsInterface;
use App\Lead\Entity\Lead;
use App\Lead\Enum\LeadStatus;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Lit et écrit les demandes de devis dans la table lead via des requêtes préparées.
 */
final class LeadRepository implements LeadStatsInterface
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
     * @return list<Lead>
     */
    public function findPaginated(?LeadStatus $status, string $search, int $page): array
    {
        [$where, $params] = $this->buildFilter($status, $search);
        $offset = max(0, ($page - 1) * self::PER_PAGE);
        $params['limit'] = self::PER_PAGE;
        $params['offset'] = $offset;

        $rows = $this->database->fetchAll(
            'SELECT * FROM `lead`' . $where . ' ORDER BY created_at DESC, id DESC LIMIT :limit OFFSET :offset',
            $params,
        );

        return array_map(fn (array $row): Lead => $this->hydrate($row), $rows);
    }

    public function countFiltered(?LeadStatus $status, string $search): int
    {
        [$where, $params] = $this->buildFilter($status, $search);
        $row = $this->database->fetchOne('SELECT COUNT(*) AS total FROM `lead`' . $where, $params);

        return (int) ($row['total'] ?? 0);
    }

    /**
     * @return list<Lead>
     */
    public function findAllFiltered(?LeadStatus $status, string $search): array
    {
        [$where, $params] = $this->buildFilter($status, $search);
        $rows = $this->database->fetchAll(
            'SELECT * FROM `lead`' . $where . ' ORDER BY created_at DESC, id DESC',
            $params,
        );

        return array_map(fn (array $row): Lead => $this->hydrate($row), $rows);
    }

    public function countNew(): int
    {
        $row = $this->database->fetchOne(
            'SELECT COUNT(*) AS total FROM `lead` WHERE status = :status',
            ['status' => LeadStatus::New->value],
        );

        return (int) ($row['total'] ?? 0);
    }

    /**
     * @return array<string, int>
     */
    public function countByStatus(): array
    {
        $counts = [];
        foreach (LeadStatus::cases() as $case) {
            $counts[$case->value] = 0;
        }

        $rows = $this->database->fetchAll('SELECT status, COUNT(*) AS total FROM `lead` GROUP BY status');
        foreach ($rows as $row) {
            $status = (string) ($row['status'] ?? '');
            if (array_key_exists($status, $counts)) {
                $counts[$status] = (int) ($row['total'] ?? 0);
            }
        }

        return $counts;
    }

    /**
     * @return list<int>
     */
    public function weeklyCounts(int $weeks = 8): array
    {
        $buckets = array_fill(0, max(1, $weeks), 0);
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $start = $now->modify('-' . ($weeks * 7) . ' days')->format('Y-m-d H:i:s');

        $rows = $this->database->fetchAll(
            'SELECT created_at FROM `lead` WHERE status <> :spam AND created_at >= :start',
            ['spam' => LeadStatus::Spam->value, 'start' => $start],
        );

        $nowTs = $now->getTimestamp();
        foreach ($rows as $row) {
            $created = strtotime((string) ($row['created_at'] ?? '') . ' UTC');
            if ($created === false) {
                continue;
            }
            $daysAgo = (int) floor(max(0, $nowTs - $created) / 86400);
            $index = ($weeks - 1) - intdiv($daysAgo, 7);
            if ($index >= 0 && $index < $weeks) {
                $buckets[$index]++;
            }
        }

        return $buckets;
    }

    /**
     * @return list<Lead>
     */
    public function recentToProcess(int $limit = 6): array
    {
        $rows = $this->database->fetchAll(
            'SELECT * FROM `lead`
             WHERE status IN (:new, :in_progress)
             ORDER BY CASE WHEN status = :new_order THEN 0 ELSE 1 END ASC, created_at DESC, id DESC
             LIMIT :limit',
            [
                'new' => LeadStatus::New->value,
                'in_progress' => LeadStatus::InProgress->value,
                'new_order' => LeadStatus::New->value,
                'limit' => max(1, $limit),
            ],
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

    public function updateStatus(int $id, LeadStatus $status): void
    {
        $this->database->execute(
            'UPDATE `lead` SET status = :status, updated_at = UTC_TIMESTAMP() WHERE id = :id',
            ['id' => $id, 'status' => $status->value],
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
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function buildFilter(?LeadStatus $status, string $search): array
    {
        $conditions = [];
        $params = [];

        if ($status !== null) {
            $conditions[] = 'status = :status';
            $params['status'] = $status->value;
        }

        $trimmed = trim($search);
        if ($trimmed !== '') {
            $term = '%' . mb_strtolower($trimmed, 'UTF-8') . '%';
            $conditions[] = '(LOWER(name) LIKE :q_name OR LOWER(COALESCE(company, \'\')) LIKE :q_company OR LOWER(email) LIKE :q_email OR LOWER(COALESCE(service_code, \'\')) LIKE :q_service OR LOWER(message) LIKE :q_message)';
            $params['q_name'] = $term;
            $params['q_company'] = $term;
            $params['q_email'] = $term;
            $params['q_service'] = $term;
            $params['q_message'] = $term;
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
