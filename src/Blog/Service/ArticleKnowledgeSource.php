<?php

declare(strict_types=1);

namespace App\Blog\Service;

use App\Blog\Block\ArticleBlockCodec;
use App\Blog\Block\ArticleBlockInterface;
use App\Blog\Repository\ArticleKnowledgeRepository;
use App\Chatbot\Contract\KnowledgeSourceInterface;
use App\Chatbot\Dto\KnowledgeDocument;
use App\Content\Contract\TokenReplacerInterface;
use App\Shared\Text\PlainText;

/**
 * Confie au chatbot les articles du blog.
 */
final class ArticleKnowledgeSource implements KnowledgeSourceInterface
{
    public function __construct(
        private readonly ArticleKnowledgeRepository $repository,
        private readonly ArticleBlockCodec $codec,
        private readonly TokenReplacerInterface $tokens,
    ) {
    }

    public function documents(string $locale): iterable
    {
        foreach ($this->repository->findPublished($locale) as $row) {
            $blocks = array_map(
                static fn (ArticleBlockInterface $block): string => PlainText::fromHtml($block->plainText()),
                $this->codec->decodeStored((string) $row['body_json']),
            );
            $text = PlainText::lines([(string) $row['summary'], ...$blocks]);

            yield new KnowledgeDocument(
                'article',
                (string) $row['slug'],
                (string) $row['title'],
                '/blog/' . $row['slug'],
                $this->tokens->replace($text),
                (string) $row['published_at'],
            );
        }
    }
}
