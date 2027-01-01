<?php

declare(strict_types=1);

namespace App\Chatbot\Service;

use App\Chatbot\Contract\ChatReply;
use App\Content\Contract\ContentReaderInterface;

/**
 * Réponses des questions proposées : écrites et modifiables, sans appel à un fournisseur.
 */
final class WrittenAnswers
{
    private const array QUESTIONS = ['prix', 'boutique', 'choisir', 'suivi'];

    private const string HUMAN = 'humain';

    public function __construct(
        private readonly ContentReaderInterface $content,
        private readonly ReplyBuilder $replies,
    ) {
    }

    /** Reconnaît la tuile touchée, ou la question proposée recopiée à l'identique. */
    public function match(?string $suggestion, string $text, string $locale): ?string
    {
        if ($suggestion !== null) {
            return in_array($suggestion, [...self::QUESTIONS, self::HUMAN], true) ? $suggestion : null;
        }
        $wanted = $this->normalize($text);
        foreach (self::QUESTIONS as $code) {
            if ($wanted === $this->normalize($this->content->text("chatbot.$code.question", $locale))) {
                return $code;
            }
        }

        return $wanted === $this->normalize($this->question(self::HUMAN, $locale)) ? self::HUMAN : null;
    }

    public function question(string $code, string $locale): string
    {
        $key = $code === self::HUMAN ? 'chatbot.messages.bouton_humain' : "chatbot.$code.question";

        return $this->content->text($key, $locale);
    }

    public function reply(string $code, string $locale): ChatReply
    {
        if ($code === self::HUMAN) {
            return new ChatReply($this->content->text('chatbot.messages.humain', $locale), form: true);
        }

        $cards = [];
        foreach ($this->content->items("chatbot.$code.cartes", $locale) as $item) {
            $cards[] = ['name' => (string) ($item['nom'] ?? ''), 'price' => (string) ($item['prix'] ?? '')];
        }
        $links = [];
        foreach ($this->content->items("chatbot.$code.liens", $locale) as $item) {
            $link = $item['lien'] ?? null;
            if (is_array($link)) {
                $links[] = ['label' => (string) ($link['label'] ?? ''), 'url' => (string) ($link['url'] ?? '')];
            }
        }

        return new ChatReply(
            $this->content->text("chatbot.$code.reponse", $locale),
            $cards,
            [...$links, $this->replies->quoteButton($locale)],
        );
    }

    private function normalize(string $text): string
    {
        return mb_strtolower((string) preg_replace('/[^\p{L}\p{N}]+/u', '', $text));
    }
}
