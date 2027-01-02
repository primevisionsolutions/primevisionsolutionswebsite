<?php

declare(strict_types=1);

namespace App\Chatbot\Service;

/**
 * Refuse une réponse qui cite un montant absent des sources (hors totaux justes de la fiche), « commission » ou un lien externe.
 */
final class AnswerGuard
{
    private const string NUMBER = '\d{1,3}(?:[\s.\x{00A0}\x{202F}]\d{3})+|\d+';

    private const string MONTHLY = 'par\s+mois|\/\s*mois|mensuels?|per\s+month|monthly|al\s+mese';

    public function __construct(
        private readonly string $siteHost = 'primevisionsolutions.fr',
    ) {
    }

    public function accepts(string $answer, string $sources, string $priceSheet = ''): bool
    {
        return $this->rejection($answer, $sources, $priceSheet) === null;
    }

    /** @return ?array{reason: string, amounts: list<string>} */
    public function rejection(string $answer, string $sources, string $priceSheet = ''): ?array
    {
        if (mb_stripos($answer, 'commission') !== false) {
            return ['reason' => 'commission', 'amounts' => []];
        }
        if ($this->hasExternalLink($answer)) {
            return ['reason' => 'external_link', 'amounts' => []];
        }

        $sheet = $this->sheetPrices($priceSheet !== '' ? $priceSheet : $sources);
        $allowed = array_values(array_unique([
            ...$this->amounts($sources),
            ...$this->pairAndTripleSums($sheet['oneTime']),
            ...$this->pairAndTripleSums($sheet['monthly']),
        ]));
        $rejected = array_values(array_diff($this->amounts($answer), $allowed));
        if ($rejected !== []) {
            return ['reason' => 'unverified_amounts', 'amounts' => $rejected];
        }

        return null;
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

    /** @return array{oneTime: list<int>, monthly: list<int>} */
    private function sheetPrices(string $sheet): array
    {
        $pattern = '/(?:(?:€\s*(' . self::NUMBER . '))|(' . self::NUMBER . ')(?:,(\d+))?\s*(k)?\s*(?:€|euros?\b|eur\b|HT\b|TTC\b))(?:\s*(?:HT|TTC))?(\s*(?:' . self::MONTHLY . '))?/iu';
        preg_match_all($pattern, $sheet, $matches, PREG_SET_ORDER);

        $oneTime = [];
        $monthly = [];
        foreach ($matches as $match) {
            $digits = (string) preg_replace('/\D/u', '', ($match[1] ?? '') !== '' ? $match[1] : ($match[2] ?? ''));
            $decimals = rtrim($match[3] ?? '', '0');
            if ($decimals !== '' || !ctype_digit($digits)) {
                continue;
            }
            $value = (int) ($digits . (($match[4] ?? '') !== '' ? '000' : ''));
            if (trim($match[5] ?? '') !== '') {
                $monthly[] = $value;
            } else {
                $oneTime[] = $value;
            }
        }

        return ['oneTime' => array_values(array_unique($oneTime)), 'monthly' => array_values(array_unique($monthly))];
    }

    /**
     * @param list<int> $prices
     * @return list<string>
     */
    private function pairAndTripleSums(array $prices): array
    {
        $sums = [];
        $count = count($prices);
        for ($i = 0; $i < $count; $i++) {
            for ($j = $i + 1; $j < $count; $j++) {
                $pair = $prices[$i] + $prices[$j];
                $sums[] = (string) $pair;
                for ($k = $j + 1; $k < $count; $k++) {
                    $sums[] = (string) ($pair + $prices[$k]);
                }
            }
        }

        return array_values(array_unique($sums));
    }
}
