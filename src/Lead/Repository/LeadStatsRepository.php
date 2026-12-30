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
 * Fournit les lectures agrégées des demandes de devis exposées au tableau de bord.
 */
final class LeadStatsRepository implements LeadStatsInterface
{
    public function __construct(
        private readonly Database $database,
    ) {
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
