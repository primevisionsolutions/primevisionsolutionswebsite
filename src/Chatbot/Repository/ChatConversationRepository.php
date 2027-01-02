<?php

declare(strict_types=1);

namespace App\Chatbot\Repository;

use App\Core\Database\Database;

/**
 * Enregistre les conversations et leurs messages, et efface les anciennes.
 */
final class ChatConversationRepository
{
    public function __construct(
        private readonly Database $database,
    ) {
    }

    public function create(string $publicId, string $sessionHash, string $locale): int
    {
        $this->database->execute(
            'INSERT INTO chat_conversation (public_id, session_hash, locale, created_at, updated_at)
             VALUES (:public_id, :session_hash, :locale, UTC_TIMESTAMP(), UTC_TIMESTAMP())',
            ['public_id' => $publicId, 'session_hash' => $sessionHash, 'locale' => $locale],
        );

        return $this->database->lastInsertId();
    }

    /** Une conversation n'est retrouvée que par la session qui l'a ouverte. */
    public function findOwned(string $publicId, string $sessionHash): ?int
    {
        $row = $this->database->fetchOne(
            'SELECT id FROM chat_conversation WHERE public_id = :public_id AND session_hash = :session_hash',
            ['public_id' => $publicId, 'session_hash' => $sessionHash],
        );

        return $row !== null ? (int) $row['id'] : null;
    }

    public function addMessage(int $conversationId, string $role, string $body, ?int $providerId = null, ?int $sent = null, ?int $received = null): void
    {
        $this->database->execute(
            'INSERT INTO chat_message (conversation_id, role, body, provider_id, tokens_sent, tokens_received,
                created_at, updated_at)
             VALUES (:conversation, :role, :body, :provider, :sent, :received, UTC_TIMESTAMP(), UTC_TIMESTAMP())',
            [
                'conversation' => $conversationId,
                'role' => $role,
                'body' => $body,
                'provider' => $providerId,
                'sent' => $sent,
                'received' => $received,
            ],
        );
        $this->database->execute(
            'UPDATE chat_conversation SET updated_at = UTC_TIMESTAMP() WHERE id = :id',
            ['id' => $conversationId],
        );
    }

    /** @return list<array{role: string, body: string}> les derniers messages, du plus ancien au plus récent */
    public function lastMessages(int $conversationId, int $limit): array
    {
        $rows = $this->database->fetchAll(
            'SELECT role, body FROM chat_message WHERE conversation_id = :id ORDER BY id DESC LIMIT ' . max(1, $limit),
            ['id' => $conversationId],
        );

        return array_map(
            static fn (array $row): array => ['role' => (string) $row['role'], 'body' => (string) $row['body']],
            array_reverse($rows),
        );
    }

    public function deleteOlderThan(int $days): void
    {
        $this->database->execute(
            'DELETE FROM chat_conversation WHERE updated_at < :limit',
            ['limit' => gmdate('Y-m-d H:i:s', time() - $days * 86400)],
        );
    }

    /** @return list<array<string, mixed>> les plus récentes, avec leur première question */
    public function findRecent(int $limit = 100): array
    {
        return $this->database->fetchAll(
            "SELECT c.id, c.locale, c.created_at, c.updated_at,
                    (SELECT COUNT(*) FROM chat_message m WHERE m.conversation_id = c.id AND m.role = 'visitor') AS questions,
                    (SELECT m.body FROM chat_message m WHERE m.conversation_id = c.id ORDER BY m.id LIMIT 1) AS first_question
             FROM chat_conversation c
             ORDER BY c.updated_at DESC, c.id DESC
             LIMIT " . max(1, $limit),
        );
    }

    /** @return list<array<string, mixed>> */
    public function findMessages(int $conversationId): array
    {
        return $this->database->fetchAll(
            'SELECT m.role, m.body, m.created_at, m.tokens_sent, m.tokens_received, p.name AS provider
             FROM chat_message m
             LEFT JOIN ai_provider p ON p.id = m.provider_id
             WHERE m.conversation_id = :id ORDER BY m.id',
            ['id' => $conversationId],
        );
    }
}
