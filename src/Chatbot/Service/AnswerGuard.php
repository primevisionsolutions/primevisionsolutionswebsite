<?php

declare(strict_types=1);

namespace App\Chatbot\Service;

/**
 * Refuse une réponse qui cite un montant absent des sources, le mot « commission » ou un lien externe.
 */
final class AnswerGuard
{
    private const string NUMBER = '\d{1,3}(?:[\s.\x{00A0}\x{202F}]\d{3})+|\d+';

    public function __construct(
        private readonly string $siteHost = 'primevisionsolutions.fr',
    ) {
    }

    public function accepts(string $answer, string $sources): bool
    {
        if (mb_stripos($answer, 'commission') !== false || $this->hasExternalLink($answer)) {
            return false;
        }

        return array_diff($this->amounts($answer), $this->amounts($sources)) === [];
    }

    /** Retire la mise en forme qu'un modèle ajoute malgré la consigne. */
    public function plain(string $answer): string
    {
        $text = (string) preg_replace('/\*\*|__|`|^#{1,6}\s*/mu', '', $answer);

        return trim($text);
    }

    private function hasExternalLink(string $answer): bool
    {
        $withoutSite = str_ireplace(
            ['https://www.' . $this->siteHost, 'https://' . $this->siteHost, 'www.' . $this->siteHost, $this->siteHost],
            '',
            $answer,
        );

        return preg_match('#https?://|\bwww\.|\b[a-z0-9-]+\.(?:com|fr|net|org|io|ai|co|app|dev|eu)\b#i', $withoutSite) === 1;
    }

    /** @return list<string> montants en euros, ou suivis de HT ou TTC, réduits à leurs chiffres */
    private function amounts(string $text): array
    {
        $pattern = '/(?:€\s*(' . self::NUMBER . '))|(' . self::NUMBER . ')(?:,(\d+))?\s*(k)?\s*(?:€|euros?\b|eur\b|HT\b|TTC\b)/iu';
        preg_match_all($pattern, $text, $matches, PREG_SET_ORDER);

        return array_values(array_unique(array_map(static function (array $match): string {
            $digits = (string) preg_replace('/\D/u', '', ($match[1] ?? '') !== '' ? $match[1] : ($match[2] ?? ''));
            $decimals = rtrim($match[3] ?? '', '0');
            $thousands = ($match[4] ?? '') !== '' ? '000' : '';

            return $digits . $thousands . ($decimals !== '' ? ',' . $decimals : '');
        }, $matches)));
    }
}
