<?php

declare(strict_types=1);

namespace App\Chatbot;

/**
 * Base de connaissances de l'assistant : recherche locale par mots-clés (aucune IA externe, aucun coût).
 * Le moteur de recherche est celui de src/Cms/chatbot-rag.php, alimenté par le catalogue, la FAQ et les contenus.
 */
final class KnowledgeBase
{
    /**
     * @param array<string, mixed> $services
     * @param array<string, string> $slugs
     * @param array<string, mixed> $tarifs
     * @param array<int, mixed> $faq
     */
    public function __construct(
        private readonly string $engineFile,
        private readonly array $services,
        private readonly array $slugs,
        private readonly array $tarifs,
        private readonly array $faq,
    ) {}

    public function hasService(string $code): bool
    {
        return isset($this->services[$code]);
    }

    /**
     * @return array{cards: list<array<string, mixed>>, suggestions: list<array<string, mixed>>}&array<string, mixed>
     */
    public function answer(string $question, ?string $serviceCode): array
    {
        require_once $this->engineFile;

        /** @var array{cards: list<array<string, mixed>>, suggestions: list<array<string, mixed>>}&array<string, mixed> */
        return \App\Chatbot\RagEngine::answer($question, $serviceCode, $this->services, $this->slugs, $this->tarifs, $this->faq);
    }
}
