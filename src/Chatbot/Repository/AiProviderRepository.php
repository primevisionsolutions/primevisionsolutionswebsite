<?php

declare(strict_types=1);

namespace App\Chatbot\Repository;

use App\Chatbot\Dto\AiProviderInput;
use App\Chatbot\Entity\AiProvider;
use App\Core\Database\Database;

/**
 * Lit et écrit les fournisseurs d'IA, dans leur ordre d'appel.
 */
final class AiProviderRepository
{
    public function __construct(
        private readonly Database $database,
    ) {
    }

    /** @return list<AiProvider> */
    public function findAll(): array
    {
        $rows = $this->database->fetchAll('SELECT * FROM ai_provider ORDER BY position, id');

        return array_map($this->hydrate(...), $rows);
    }

    public function findById(int $id): ?AiProvider
    {
        $row = $this->database->fetchOne('SELECT * FROM ai_provider WHERE id = :id', ['id' => $id]);

        return $row !== null ? $this->hydrate($row) : null;
    }

    /** Ajoute le fournisseur désactivé, à la fin de l'ordre d'appel. */
    public function insert(AiProviderInput $input, string $keyCipher, string $keyHint): int
    {
        $last = $this->database->fetchOne('SELECT COALESCE(MAX(position), 0) AS position FROM ai_provider');
        $this->database->execute(
            'INSERT INTO ai_provider (name, base_url, model, api_key_cipher, api_key_hint, is_active,
                position, daily_limit, created_at, updated_at)
             VALUES (:name, :base_url, :model, :cipher, :hint, 0, :position, :daily_limit,
                UTC_TIMESTAMP(), UTC_TIMESTAMP())',
            [
                'name' => $input->name,
                'base_url' => $input->baseUrl,
                'model' => $input->model,
                'cipher' => $keyCipher,
                'hint' => $keyHint,
                'position' => (int) ($last['position'] ?? 0) + 1,
                'daily_limit' => $input->dailyLimit,
            ],
        );

        return $this->database->lastInsertId();
    }

    public function update(int $id, AiProviderInput $input, string $keyCipher, string $keyHint): void
    {
        $this->database->execute(
            'UPDATE ai_provider SET name = :name, base_url = :base_url, model = :model,
                api_key_cipher = :cipher, api_key_hint = :hint, daily_limit = :daily_limit,
                updated_at = UTC_TIMESTAMP() WHERE id = :id',
            [
                'id' => $id,
                'name' => $input->name,
                'base_url' => $input->baseUrl,
                'model' => $input->model,
                'cipher' => $keyCipher,
                'hint' => $keyHint,
                'daily_limit' => $input->dailyLimit,
            ],
        );
    }

    public function setActive(int $id, bool $active): void
    {
        $this->database->execute(
            'UPDATE ai_provider SET is_active = :active, updated_at = UTC_TIMESTAMP() WHERE id = :id',
            ['id' => $id, 'active' => $active ? 1 : 0],
        );
    }

    public function delete(int $id): void
    {
        $this->database->execute('DELETE FROM ai_provider WHERE id = :id', ['id' => $id]);
    }

    /** @param list<int> $ids tous les fournisseurs, dans le nouvel ordre */
    public function reorder(array $ids): void
    {
        $this->database->transaction(function () use ($ids): void {
            foreach ($ids as $index => $id) {
                $this->database->execute(
                    'UPDATE ai_provider SET position = :position, updated_at = UTC_TIMESTAMP() WHERE id = :id',
                    ['id' => $id, 'position' => $index + 1],
                );
            }
        });
    }

    /** Garde la dernière erreur et, le cas échéant, met le fournisseur de côté jusqu'à l'instant indiqué (UTC). */
    public function recordFailure(int $id, string $failure, ?string $cooldownUntilUtc): void
    {
        $this->database->execute(
            'UPDATE ai_provider SET last_failure = :failure, failed_at = UTC_TIMESTAMP(), cooldown_until = :cooldown
             WHERE id = :id',
            ['id' => $id, 'failure' => $failure, 'cooldown' => $cooldownUntilUtc],
        );
    }

    public function clearFailure(int $id): void
    {
        $this->database->execute(
            'UPDATE ai_provider SET last_failure = NULL, failed_at = NULL, cooldown_until = NULL WHERE id = :id',
            ['id' => $id],
        );
    }

    /** @return array<int, int> identifiant du fournisseur => réponses données depuis l'instant indiqué */
    public function countAnswersSince(string $sinceUtc): array
    {
        $rows = $this->database->fetchAll(
            'SELECT provider_id, COUNT(*) AS total FROM chat_message
             WHERE provider_id IS NOT NULL AND role = :role AND created_at >= :since
             GROUP BY provider_id',
            ['role' => 'assistant', 'since' => $sinceUtc],
        );

        $counts = [];
        foreach ($rows as $row) {
            $counts[(int) $row['provider_id']] = (int) $row['total'];
        }

        return $counts;
    }

    /** @param array<string, mixed> $row */
    private function hydrate(array $row): AiProvider
    {
        return new AiProvider(
            id: (int) $row['id'],
            name: (string) $row['name'],
            baseUrl: (string) $row['base_url'],
            model: (string) $row['model'],
            apiKeyCipher: (string) $row['api_key_cipher'],
            apiKeyHint: (string) $row['api_key_hint'],
            isActive: (int) $row['is_active'] === 1,
            position: (int) $row['position'],
            dailyLimit: $row['daily_limit'] !== null ? (int) $row['daily_limit'] : null,
            cooldownUntil: $row['cooldown_until'] !== null ? (string) $row['cooldown_until'] : null,
            lastFailure: $row['last_failure'] !== null ? (string) $row['last_failure'] : null,
            failedAt: $row['failed_at'] !== null ? (string) $row['failed_at'] : null,
        );
    }
}
