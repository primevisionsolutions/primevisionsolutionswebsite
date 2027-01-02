<?php

declare(strict_types=1);

namespace App\Chatbot\Contract;

/**
 * Réponse de l'assistant : un texte simple, et les cartes et boutons construits par le serveur.
 */
final readonly class ChatReply
{
    /**
     * @param list<array{name: string, price: string}> $cards
     * @param list<array{label: string, url: string}> $links une adresse vide ouvre le formulaire de contact
     */
    public function __construct(
        public string $text,
        public array $cards = [],
        public array $links = [],
        public bool $form = false,
        public string $conversationId = '',
    ) {
    }

    public function withConversation(string $conversationId): self
    {
        return new self($this->text, $this->cards, $this->links, $this->form, $conversationId);
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'ok' => true,
            'message' => $this->text,
            'cards' => $this->cards,
            'links' => $this->links,
            'form' => $this->form,
            'conversation' => $this->conversationId,
        ];
    }
}
