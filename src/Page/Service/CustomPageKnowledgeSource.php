<?php

declare(strict_types=1);

namespace App\Page\Service;

use App\Chatbot\Contract\KnowledgeSourceInterface;
use App\Chatbot\Dto\KnowledgeDocument;
use App\Content\Contract\TokenReplacerInterface;
use App\Page\Repository\CustomPageKnowledgeRepository;
use App\Shared\Text\PlainText;

/**
 * Confie au chatbot les pages ajoutées depuis le dashboard.
 */
final class CustomPageKnowledgeSource implements KnowledgeSourceInterface
{
    public function __construct(
        private readonly CustomPageKnowledgeRepository $repository,
        private readonly TokenReplacerInterface $tokens,
    ) {
    }

    public function documents(string $locale): iterable
    {
        foreach ($this->repository->findPublished($locale) as $row) {
            $text = PlainText::lines([(string) $row['summary'], PlainText::fromHtml((string) $row['body_html'])]);

            yield new KnowledgeDocument(
                'custom_page',
                (string) $row['slug'],
                (string) $row['title'],
                '/' . $row['slug'],
                $this->tokens->replace($text),
                (string) $row['published_at'],
            );
        }
    }
}
