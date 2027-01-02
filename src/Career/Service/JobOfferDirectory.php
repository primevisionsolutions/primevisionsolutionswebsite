<?php

declare(strict_types=1);

namespace App\Career\Service;

use App\Career\Dto\JobOfferCard;
use App\Career\Repository\PublishedJobOfferRepository;
use App\Content\Contract\ContentReaderInterface;
use App\Localization\Contract\LocaleProviderInterface;
use Collator;

/**
 * Prépare les lignes d'offres en ligne, les filtres d'équipe et de compétence et le libellé de compteur.
 */
final class JobOfferDirectory
{
    public function __construct(
        private readonly PublishedJobOfferRepository $offers,
        private readonly ContentReaderInterface $content,
        private readonly LocaleProviderInterface $locales,
    ) {
    }

    /**
     * @return list<JobOfferCard>
     */
    public function cards(): array
    {
        $rows = $this->offers->findOnline($this->locales->current());
        $prefix = trim($this->content->text('carrieres.offres.teletravail_prefixe'));

        $cards = [];
        foreach ($rows as $row) {
            $cards[] = $this->buildCard($row, $prefix);
        }

        return $cards;
    }

    /**
     * @param list<JobOfferCard> $cards
     * @return list<string>
     */
    public function departments(array $cards): array
    {
        $seen = [];
        $list = [];
        foreach ($cards as $card) {
            if ($card->department === '' || isset($seen[$card->department])) {
                continue;
            }
            $seen[$card->department] = true;
            $list[] = $card->department;
        }

        return $list;
    }

    /**
     * Retourne les compétences uniques triées en ordre alphabétique français sans accents ni casse.
     *
     * @param list<JobOfferCard> $cards
     * @return list<string>
     */
    public function skills(array $cards): array
    {
        $unique = [];
        foreach ($cards as $card) {
            foreach ($card->skills as $skill) {
                $key = $this->normalizeForSort($skill);
                if (!isset($unique[$key])) {
                    $unique[$key] = $skill;
                }
            }
        }

        $values = array_values($unique);
        $this->sortFrench($values);

        return $values;
    }

    public function countLabel(int $count): string
    {
        if ($count === 1) {
            return $this->content->text('carrieres.ouverture.bouton_un');
        }
        $word = $count >= 2 && $count <= 9
            ? $this->content->text('blog.cartes.nombre_' . $count)
            : (string) $count;

        return str_replace('{n}', $word, $this->content->text('carrieres.ouverture.bouton_plusieurs'));
    }

    /**
     * @param array<string, mixed> $row
     */
    private function buildCard(array $row, string $remotePrefix): JobOfferCard
    {
        $slug = (string) ($row['slug'] ?? '');
        $title = trim((string) ($row['title'] ?? ''));
        [$titleMain, $titleSuffix] = $this->splitTitle($title);
        $department = trim((string) ($row['department'] ?? ''));
        $summary = trim((string) ($row['summary'] ?? ''));
        $contractParts = array_filter(
            [trim((string) ($row['contract_type'] ?? '')), trim((string) ($row['work_hours'] ?? ''))],
            static fn (string $part): bool => $part !== '',
        );
        $remoteLine = $this->formatRemote(trim((string) ($row['remote_policy'] ?? '')), $remotePrefix);
        $skills = $this->parseSkills((string) ($row['skills'] ?? ''));
        $searchParts = array_merge([$department, $titleMain, $summary, $remoteLine], $skills);

        return new JobOfferCard(
            id: (int) ($row['id'] ?? 0),
            slug: $slug,
            url: '/carrieres/' . $slug,
            applyUrl: '/carrieres/' . $slug . '#postuler',
            isFeatured: (int) ($row['is_featured'] ?? 0) === 1,
            department: $department,
            titleMain: $titleMain,
            titleSuffix: $titleSuffix,
            titlePlain: $titleMain,
            summary: $summary,
            contractLine: implode(', ', $contractParts),
            remoteLine: $remoteLine,
            skillsLine: implode(', ', array_slice($skills, 0, 3)),
            skills: $skills,
            searchText: implode(' ', array_filter($searchParts, static fn (string $part): bool => $part !== '')),
        );
    }

    /**
     * @return array{0: string, 1: string}
     */
    public function splitTitle(string $title): array
    {
        if (preg_match('/^(.*?)\s*(\([^()]+\))$/u', $title, $matches) === 1) {
            return [trim($matches[1]), trim($matches[2])];
        }

        return [$title, ''];
    }

    public function formatRemote(string $remote, string $prefix): string
    {
        if ($remote === '') {
            return '';
        }
        if (mb_stripos($remote, 'télétravail') !== false || mb_stripos($remote, 'remote') !== false || ($prefix !== '' && mb_stripos($remote, $prefix) !== false)) {
            return $remote;
        }
        $lowered = mb_strtolower(mb_substr($remote, 0, 1)) . mb_substr($remote, 1);

        return $prefix !== '' ? $prefix . ' ' . $lowered : $remote;
    }

    /**
     * @return list<string>
     */
    public function parseSkills(string $raw): array
    {
        $skills = [];
        foreach (explode(',', $raw) as $part) {
            $trimmed = trim($part);
            if ($trimmed !== '') {
                $skills[] = $trimmed;
            }
        }

        return $skills;
    }

    /**
     * Sépare un suffixe d'arrondissement (ex. « Paris 8e ») pour afficher le « e » en exposant.
     *
     * @return array{main: string, sup: string}
     */
    public function formatLocationParts(string $location): array
    {
        if (preg_match('/^(.*\d)(e|st|nd|rd|th)$/u', trim($location), $matches) === 1) {
            return ['main' => $matches[1], 'sup' => $matches[2]];
        }

        return ['main' => trim($location), 'sup' => ''];
    }

    /**
     * @param list<string> $values
     */
    private function sortFrench(array &$values): void
    {
        if (class_exists(Collator::class)) {
            $collatorLocale = strtolower($this->locales->current()) === 'en' ? 'en_GB' : 'fr_FR';
            $collator = new Collator($collatorLocale);
            $collator->setStrength(Collator::PRIMARY);
            $collator->sort($values);

            return;
        }

        usort(
            $values,
            fn (string $first, string $second): int => strcmp($this->normalizeForSort($first), $this->normalizeForSort($second)),
        );
    }

    private function normalizeForSort(string $value): string
    {
        $lower = mb_strtolower($value, 'UTF-8');
        $transliterated = function_exists('iconv') ? iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $lower) : false;

        return is_string($transliterated) && $transliterated !== '' ? $transliterated : $lower;
    }
}
