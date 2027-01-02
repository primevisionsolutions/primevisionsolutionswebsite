<?php

declare(strict_types=1);

namespace App\Career\Repository;

use App\Career\Contract\ApplicationStatsInterface;
use App\Career\Entity\JobApplication;
use App\Career\Enum\ApplicationStatus;
use App\Core\Database\Database;

/**
 * Lit et écrit les candidatures dans la table job_application via des requêtes préparées.
 */
final class JobApplicationRepository implements ApplicationStatsInterface
{
    public const int PER_PAGE = 50;

    public function __construct(
        private readonly Database $database,
    ) {
    }

    public function findById(int $id): ?JobApplication
    {
        $row = $this->database->fetchOne('SELECT * FROM job_application WHERE id = :id LIMIT 1', ['id' => $id]);

        return $row !== null ? $this->hydrate($row) : null;
    }

    public function referenceExists(string $reference): bool
    {
        return $this->database->fetchOne('SELECT id FROM job_application WHERE reference = :reference LIMIT 1', ['reference' => $reference]) !== null;
    }

    /** @param array<string, mixed> $data */
    public function insert(array $data): int
    {
        $this->database->execute(
            'INSERT INTO job_application (reference, offer_id, offer_title, offer_ref, civility, first_name, last_name, email, phone, message, cv_stored_name, cv_original_name, cv_mime, cv_size, status, admin_mail_sent, candidate_mail_sent, consent_at, created_at, updated_at)
             VALUES (:reference, :offer_id, :offer_title, :offer_ref, :civility, :first_name, :last_name, :email, :phone, :message, :cv_stored_name, :cv_original_name, :cv_mime, :cv_size, :status, 0, 0, :consent_at, UTC_TIMESTAMP(), UTC_TIMESTAMP())',
            $data,
        );

        return $this->database->lastInsertId();
    }

    public function markAdminMailSent(int $id, bool $sent): void
    {
        $this->database->execute('UPDATE job_application SET admin_mail_sent = :sent, updated_at = UTC_TIMESTAMP() WHERE id = :id', ['id' => $id, 'sent' => $sent ? 1 : 0]);
    }

    public function markCandidateMailSent(int $id, bool $sent): void
    {
        $this->database->execute('UPDATE job_application SET candidate_mail_sent = :sent, updated_at = UTC_TIMESTAMP() WHERE id = :id', ['id' => $id, 'sent' => $sent ? 1 : 0]);
    }

    /**
     * @return list<JobApplication>
     */
    public function findPaginated(?ApplicationStatus $status, string $search, int $page): array
    {
        [$where, $params] = $this->buildFilter($status, $search);
        $params['limit'] = self::PER_PAGE;
        $params['offset'] = max(0, ($page - 1) * self::PER_PAGE);

        $rows = $this->database->fetchAll(
            'SELECT * FROM job_application' . $where . ' ORDER BY created_at DESC, id DESC LIMIT :limit OFFSET :offset',
            $params,
        );

        return array_map(fn (array $row): JobApplication => $this->hydrate($row), $rows);
    }

    public function countFiltered(?ApplicationStatus $status, string $search): int
    {
        [$where, $params] = $this->buildFilter($status, $search);
        $row = $this->database->fetchOne('SELECT COUNT(*) AS total FROM job_application' . $where, $params);

        return (int) ($row['total'] ?? 0);
    }

    /**
     * @return list<JobApplication>
     */
    public function findAllFiltered(?ApplicationStatus $status, string $search): array
    {
        [$where, $params] = $this->buildFilter($status, $search);
        $rows = $this->database->fetchAll(
            'SELECT * FROM job_application' . $where . ' ORDER BY created_at DESC, id DESC',
            $params,
        );

        return array_map(fn (array $row): JobApplication => $this->hydrate($row), $rows);
    }

    /**
     * @return array<string, int>
     */
    public function countByStatus(): array
    {
        $counts = [];
        foreach (ApplicationStatus::cases() as $case) {
            $counts[$case->value] = 0;
        }

        $rows = $this->database->fetchAll('SELECT status, COUNT(*) AS total FROM job_application GROUP BY status');
        foreach ($rows as $row) {
            $status = (string) ($row['status'] ?? '');
            if (array_key_exists($status, $counts)) {
                $counts[$status] = (int) ($row['total'] ?? 0);
            }
        }

        return $counts;
    }

    public function countNew(): int
    {
        $row = $this->database->fetchOne(
            'SELECT COUNT(*) AS total FROM job_application WHERE status = :status',
            ['status' => ApplicationStatus::New->value],
        );

        return (int) ($row['total'] ?? 0);
    }

    /**
     * @return list<JobApplication>
     */
    public function recentToProcess(int $limit = 6): array
    {
        $rows = $this->database->fetchAll(
            'SELECT * FROM job_application
             WHERE status IN (:new, :to_call)
             ORDER BY CASE WHEN status = :new_order THEN 0 ELSE 1 END ASC, created_at DESC, id DESC
             LIMIT :limit',
            [
                'new' => ApplicationStatus::New->value,
                'to_call' => ApplicationStatus::ToCall->value,
                'new_order' => ApplicationStatus::New->value,
                'limit' => max(1, $limit),
            ],
        );

        return array_map(fn (array $row): JobApplication => $this->hydrate($row), $rows);
    }

    public function updateStatusAndNotes(int $id, ApplicationStatus $status, ?string $notes = null): void
    {
        if ($notes === null) {
            $this->database->execute(
                'UPDATE job_application SET status = :status, updated_at = UTC_TIMESTAMP() WHERE id = :id',
                ['id' => $id, 'status' => $status->value],
            );

            return;
        }

        $this->database->execute(
            'UPDATE job_application SET status = :status, internal_notes = :notes, updated_at = UTC_TIMESTAMP() WHERE id = :id',
            ['id' => $id, 'status' => $status->value, 'notes' => mb_substr($notes, 0, 2000, 'UTF-8')],
        );
    }

    public function updateNotes(int $id, string $notes): void
    {
        $this->database->execute(
            'UPDATE job_application SET internal_notes = :notes, updated_at = UTC_TIMESTAMP() WHERE id = :id',
            ['id' => $id, 'notes' => mb_substr($notes, 0, 2000, 'UTF-8')],
        );
    }

    public function delete(int $id): void
    {
        $this->database->execute('DELETE FROM job_application WHERE id = :id', ['id' => $id]);
    }

    /**
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function buildFilter(?ApplicationStatus $status, string $search): array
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
            $conditions[] = '(LOWER(first_name) LIKE :q_first ESCAPE \'!\' OR LOWER(last_name) LIKE :q_last ESCAPE \'!\' OR LOWER(CONCAT(first_name, \' \', last_name)) LIKE :q_full1 ESCAPE \'!\' OR LOWER(CONCAT(last_name, \' \', first_name)) LIKE :q_full2 ESCAPE \'!\' OR LOWER(email) LIKE :q_email ESCAPE \'!\' OR LOWER(offer_title) LIKE :q_offer ESCAPE \'!\' OR LOWER(COALESCE(message, \'\')) LIKE :q_message ESCAPE \'!\')';
            $params['q_first'] = $term;
            $params['q_last'] = $term;
            $params['q_full1'] = $term;
            $params['q_full2'] = $term;
            $params['q_email'] = $term;
            $params['q_offer'] = $term;
            $params['q_message'] = $term;
        }

        return [$conditions !== [] ? ' WHERE ' . implode(' AND ', $conditions) : '', $params];
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): JobApplication
    {
        return new JobApplication(
            id: (int) ($row['id'] ?? 0),
            reference: (string) ($row['reference'] ?? ''),
            offerId: isset($row['offer_id']) ? (int) $row['offer_id'] : null,
            offerTitle: (string) ($row['offer_title'] ?? ''),
            offerRef: isset($row['offer_ref']) && $row['offer_ref'] !== '' ? (string) $row['offer_ref'] : null,
            civility: isset($row['civility']) && $row['civility'] !== '' ? (string) $row['civility'] : null,
            firstName: (string) ($row['first_name'] ?? ''),
            lastName: (string) ($row['last_name'] ?? ''),
            email: (string) ($row['email'] ?? ''),
            phone: (string) ($row['phone'] ?? ''),
            message: isset($row['message']) ? (string) $row['message'] : null,
            cvStoredName: (string) ($row['cv_stored_name'] ?? ''),
            cvOriginalName: (string) ($row['cv_original_name'] ?? ''),
            cvMime: (string) ($row['cv_mime'] ?? 'application/octet-stream'),
            cvSize: (int) ($row['cv_size'] ?? 0),
            status: ApplicationStatus::tryFrom((string) ($row['status'] ?? '')) ?? ApplicationStatus::New,
            internalNotes: isset($row['internal_notes']) ? (string) $row['internal_notes'] : null,
            adminMailSent: ((int) ($row['admin_mail_sent'] ?? 0)) === 1,
            candidateMailSent: ((int) ($row['candidate_mail_sent'] ?? 0)) === 1,
            consentAt: (string) ($row['consent_at'] ?? ''),
            createdAt: (string) ($row['created_at'] ?? ''),
            updatedAt: (string) ($row['updated_at'] ?? ''),
        );
    }
}
