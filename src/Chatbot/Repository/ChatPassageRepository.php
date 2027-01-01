<?php

declare(strict_types=1);

namespace App\Chatbot\Repository;

use App\Chatbot\Dto\KnowledgeDocument;
use App\Core\Database\Database;

/**
 * Écrit et interroge la mémoire du chatbot : des extraits du site, cherchés en plein texte.
 */
final class ChatPassageRepository
{
    public function __construct(
        private readonly Database $database,
    ) {
    }

    /** @param list<array{locale: string, document: KnowledgeDocument, body: string}> $passages */
    public function replaceAll(array $passages): void
    {
        $this->database->transaction(function () use ($passages): void {
            $this->database->execute('DELETE FROM chat_passage');
            foreach ($passages as $passage) {
                $this->database->execute(
                    'INSERT INTO chat_passage (locale, source_type, source_key, title, url, body, visible_from,
                        created_at, updated_at)
                     VALUES (:locale, :type, :key, :title, :url, :body, :visible_from, UTC_TIMESTAMP(), UTC_TIMESTAMP())',
                    [
                        'locale' => $passage['locale'],
                        'type' => $passage['document']->type,
                        'key' => mb_substr($passage['document']->key, 0, 190),
                        'title' => mb_substr($passage['document']->title, 0, 190),
                        'url' => mb_substr($passage['document']->url, 0, 300),
                        'body' => $passage['body'],
                        'visible_from' => $passage['document']->visibleFrom,
                    ],
                );
            }
        });
    }

    /**
     * @param string $booleanQuery mots déjà nettoyés de tout opérateur
     * @return list<array{title: string, url: string, body: string}>
     */
    public function search(string $locale, string $booleanQuery, int $limit): array
    {
        $rows = $this->database->fetchAll(
            'SELECT title, url, body, MATCH(title, body) AGAINST (:score_query IN BOOLEAN MODE) AS score
             FROM chat_passage
             WHERE locale = :locale AND (visible_from IS NULL OR visible_from <= UTC_TIMESTAMP())
               AND MATCH(title, body) AGAINST (:query IN BOOLEAN MODE)
             ORDER BY score DESC, id
             LIMIT ' . max(1, $limit),
            ['score_query' => $booleanQuery, 'query' => $booleanQuery, 'locale' => $locale],
        );

        return array_map(static fn (array $row): array => [
            'title' => (string) $row['title'],
            'url' => (string) $row['url'],
            'body' => (string) $row['body'],
        ], $rows);
    }

    /** @return array{total: int, builtAt: ?string} */
    public function stats(): array
    {
        $row = $this->database->fetchOne('SELECT COUNT(*) AS total, MAX(updated_at) AS built_at FROM chat_passage');

        return [
            'total' => (int) ($row['total'] ?? 0),
            'builtAt' => isset($row['built_at']) ? (string) $row['built_at'] : null,
        ];
    }
}
