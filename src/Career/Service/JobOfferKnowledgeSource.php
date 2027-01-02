<?php

declare(strict_types=1);

namespace App\Career\Service;

use App\Career\Repository\JobOfferKnowledgeRepository;
use App\Chatbot\Contract\KnowledgeSourceInterface;
use App\Chatbot\Dto\KnowledgeDocument;
use App\Content\Contract\TokenReplacerInterface;
use App\Shared\Text\PlainText;

/**
 * Confie au chatbot les offres d'emploi publiées.
 */
final class JobOfferKnowledgeSource implements KnowledgeSourceInterface
{
    public function __construct(
        private readonly JobOfferKnowledgeRepository $repository,
        private readonly TokenReplacerInterface $tokens,
    ) {
    }

    public function documents(string $locale): iterable
    {
        $prefix = strtolower(trim($locale)) === 'en' ? 'Open position: ' : 'Offre d’emploi à pourvoir : ';
        foreach ($this->repository->findPublished($locale) as $row) {
            $text = PlainText::lines([
                $prefix . $row['title'],
                implode(', ', array_filter([(string) $row['contract_type'], (string) $row['location'], (string) $row['remote_policy'], (string) $row['salary']])),
                (string) $row['summary'],
                PlainText::fromHtml((string) $row['description_html']),
                PlainText::fromJson((string) $row['missions_json']),
                PlainText::fromJson((string) $row['profile_json']),
                PlainText::fromJson((string) $row['benefits_json']),
            ]);

            yield new KnowledgeDocument(
                'job_offer',
                (string) $row['slug'],
                (string) $row['title'],
                '/carrieres/' . $row['slug'],
                $this->tokens->replace($text),
                (string) $row['published_at'],
            );
        }
    }
}
