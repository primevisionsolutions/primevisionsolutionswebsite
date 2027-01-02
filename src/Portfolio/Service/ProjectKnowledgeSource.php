<?php

declare(strict_types=1);

namespace App\Portfolio\Service;

use App\Chatbot\Contract\KnowledgeSourceInterface;
use App\Chatbot\Dto\KnowledgeDocument;
use App\Content\Contract\TokenReplacerInterface;
use App\Portfolio\Repository\ProjectKnowledgeRepository;
use App\Shared\Text\PlainText;

/**
 * Confie au chatbot les réalisations, toujours nommées « prototype » pour ne jamais passer pour des clients.
 */
final class ProjectKnowledgeSource implements KnowledgeSourceInterface
{
    public function __construct(
        private readonly ProjectKnowledgeRepository $repository,
        private readonly TokenReplacerInterface $tokens,
    ) {
    }

    public function documents(string $locale): iterable
    {
        $isEn = strtolower(trim($locale)) === 'en';
        $note = $isEn
            ? 'Demo prototype designed by our team, not a client project.'
            : 'Prototype de démonstration conçu par notre équipe, et non le projet d’un client.';
        foreach ($this->repository->findPublished($locale) as $row) {
            $name = trim((string) $row['name']) !== '' ? (string) $row['name'] : (string) $row['title'];
            $text = PlainText::lines([
                $note,
                (string) $row['title'],
                (string) $row['summary'],
                PlainText::fromHtml((string) $row['context_html']),
                PlainText::fromHtml((string) $row['approach_html']),
                PlainText::fromJson((string) $row['approach_points_json']),
                PlainText::fromJson((string) $row['solution_json']),
                (string) $row['disclaimer'],
            ]);

            yield new KnowledgeDocument(
                'project',
                (string) $row['slug'],
                $isEn ? 'Prototype: ' . $name : 'Prototype : ' . $name,
                '/realisations/' . $row['slug'],
                $this->tokens->replace($text),
                (string) $row['published_at'],
            );
        }
    }
}
