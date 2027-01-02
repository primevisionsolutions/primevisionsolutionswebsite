<?php

declare(strict_types=1);

namespace App\Newsletter\Repository;

use App\Core\Database\Database;
use App\Newsletter\Contract\SubscriberStatsInterface;
use App\Newsletter\Entity\NewsletterSubscriber;
use App\Newsletter\Enum\SubscriberStatus;

/**
 * Lit et écrit les abonnés newsletter dans newsletter_subscriber via des requêtes préparées.
 */
final class NewsletterSubscriberRepository implements SubscriberStatsInterface
{
    public const int PER_PAGE = 50;

    public function __construct(
        private readonly Database $database,
    ) {
    }

    public function findById(int $id): ?NewsletterSubscriber
    {
        $row = $this->database->fetchOne(
            'SELECT * FROM newsletter_subscriber WHERE id = :id LIMIT 1',
            ['id' => $id],
        );

        return $row !== null ? $this->hydrate($row) : null;
    }

    public function findByEmail(string $email): ?NewsletterSubscriber
    {
        $row = $this->database->fetchOne(
            'SELECT * FROM newsletter_subscriber WHERE email = :email LIMIT 1',
            ['email' => mb_strtolower(trim($email), 'UTF-8')],
        );

        return $row !== null ? $this->hydrate($row) : null;
    }

    /**
     * Ignore une inscription en attente depuis plus de sept jours, même si elle n'est pas encore purgée.
     */
    public function findByTokenHash(string $tokenHash): ?NewsletterSubscriber
    {
        $row = $this->database->fetchOne(
            'SELECT * FROM newsletter_subscriber
             WHERE token_hash = :token_hash
               AND (status <> :pending OR COALESCE(last_sent_at, updated_at) >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 7 DAY))
             LIMIT 1',
            ['token_hash' => $tokenHash, 'pending' => SubscriberStatus::Pending->value],
        );

        return $row !== null ? $this->hydrate($row) : null;
    }

    public function insertPending(string $email, string $tokenHash, string $source): int
    {
        $this->database->execute(
            'INSERT INTO newsletter_subscriber (email, token_hash, status, source, consent_at, created_at, updated_at)
             VALUES (:email, :token_hash, :status, :source, NULL, UTC_TIMESTAMP(), UTC_TIMESTAMP())',
            [
                'email' => mb_strtolower(trim($email), 'UTF-8'),
                'token_hash' => $tokenHash,
                'status' => SubscriberStatus::Pending->value,
                'source' => $source,
            ],
        );

        return $this->database->lastInsertId();
    }

    public function purgeExpiredPending(): void
    {
        $this->database->execute(
            'DELETE FROM newsletter_subscriber
             WHERE status = :status
               AND COALESCE(last_sent_at, updated_at) < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 7 DAY)',
            ['status' => SubscriberStatus::Pending->value],
        );
    }

    /**
     * @return list<NewsletterSubscriber>
     */
    public function findPaginated(?SubscriberStatus $status, string $search, int $page): array
    {
        [$where, $params] = $this->buildFilter($status, $search);
        $params['limit'] = self::PER_PAGE;
        $params['offset'] = max(0, ($page - 1) * self::PER_PAGE);

        $rows = $this->database->fetchAll(
            'SELECT * FROM newsletter_subscriber' . $where . ' ORDER BY created_at DESC, id DESC LIMIT :limit OFFSET :offset',
            $params,
        );

        return array_map(fn (array $row): NewsletterSubscriber => $this->hydrate($row), $rows);
    }

    public function countFiltered(?SubscriberStatus $status, string $search): int
    {
        [$where, $params] = $this->buildFilter($status, $search);
        $row = $this->database->fetchOne('SELECT COUNT(*) AS total FROM newsletter_subscriber' . $where, $params);

        return (int) ($row['total'] ?? 0);
    }

    /**
     * @return list<NewsletterSubscriber>
     */
    public function findConfirmedForExport(): array
    {
        $rows = $this->database->fetchAll(
            'SELECT * FROM newsletter_subscriber WHERE status = :status ORDER BY email ASC',
            ['status' => SubscriberStatus::Confirmed->value],
        );

        return array_map(fn (array $row): NewsletterSubscriber => $this->hydrate($row), $rows);
    }

    public function countConfirmed(): int
    {
        $row = $this->database->fetchOne(
            'SELECT COUNT(*) AS total FROM newsletter_subscriber WHERE status = :status',
            ['status' => SubscriberStatus::Confirmed->value],
        );

        return (int) ($row['total'] ?? 0);
    }

    public function markConfirmed(int $id): void
    {
        $this->database->execute(
            'UPDATE newsletter_subscriber
             SET status = :status, consent_at = UTC_TIMESTAMP(), confirmed_at = UTC_TIMESTAMP(), unsubscribed_at = NULL, updated_at = UTC_TIMESTAMP()
             WHERE id = :id AND status = :pending',
            ['id' => $id, 'status' => SubscriberStatus::Confirmed->value, 'pending' => SubscriberStatus::Pending->value],
        );
    }

    public function markUnsubscribed(int $id): void
    {
        $this->database->execute(
            'UPDATE newsletter_subscriber
             SET status = :status, token_hash = NULL, unsubscribed_at = UTC_TIMESTAMP(), updated_at = UTC_TIMESTAMP()
             WHERE id = :id',
            ['id' => $id, 'status' => SubscriberStatus::Unsubscribed->value],
        );
    }

    public function markPendingResubscribe(int $id, string $tokenHash): void
    {
        $this->database->execute(
            'UPDATE newsletter_subscriber
             SET status = :status, token_hash = :token_hash, consent_at = NULL, confirmed_at = NULL, updated_at = UTC_TIMESTAMP()
             WHERE id = :id',
            [
                'id' => $id,
                'status' => SubscriberStatus::Pending->value,
                'token_hash' => $tokenHash,
            ],
        );
    }

    public function markSentNow(int $id): void
    {
        $this->database->execute(
            'UPDATE newsletter_subscriber SET last_sent_at = UTC_TIMESTAMP(), updated_at = UTC_TIMESTAMP() WHERE id = :id',
            ['id' => $id],
        );
    }

    public function clearLastSent(int $id): void
    {
        $this->database->execute(
            'UPDATE newsletter_subscriber SET last_sent_at = NULL, updated_at = UTC_TIMESTAMP() WHERE id = :id',
            ['id' => $id],
        );
    }

    public function delete(int $id): void
    {
        $this->database->execute('DELETE FROM newsletter_subscriber WHERE id = :id', ['id' => $id]);
    }

    /**
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function buildFilter(?SubscriberStatus $status, string $search): array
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
            $conditions[] = 'LOWER(email) LIKE :q_email ESCAPE \'!\'';
            $params['q_email'] = $term;
        }

        return [$conditions !== [] ? ' WHERE ' . implode(' AND ', $conditions) : '', $params];
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): NewsletterSubscriber
    {
        return new NewsletterSubscriber(
            id: (int) ($row['id'] ?? 0),
            email: (string) ($row['email'] ?? ''),
            tokenHash: isset($row['token_hash']) && $row['token_hash'] !== '' ? (string) $row['token_hash'] : null,
            status: SubscriberStatus::tryFrom((string) ($row['status'] ?? '')) ?? SubscriberStatus::Pending,
            source: (string) ($row['source'] ?? ''),
            consentAt: isset($row['consent_at']) && $row['consent_at'] !== '' ? (string) $row['consent_at'] : null,
            confirmedAt: isset($row['confirmed_at']) && $row['confirmed_at'] !== '' ? (string) $row['confirmed_at'] : null,
            unsubscribedAt: isset($row['unsubscribed_at']) && $row['unsubscribed_at'] !== '' ? (string) $row['unsubscribed_at'] : null,
            lastSentAt: isset($row['last_sent_at']) && $row['last_sent_at'] !== '' ? (string) $row['last_sent_at'] : null,
            createdAt: (string) ($row['created_at'] ?? ''),
            updatedAt: (string) ($row['updated_at'] ?? ''),
        );
    }
}
