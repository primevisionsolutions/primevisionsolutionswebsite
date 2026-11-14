<?php

declare(strict_types=1);

namespace App\Careers;

/**
 * Liste des offres publiées (/carrieres) : pôles, compétences clés et filtres (pôle, compétence, recherche libre),
 * appliqués côté serveur pour fonctionner aussi sans JavaScript.
 */
final class JobBoard
{
    private const MAX_SKILL_TAGS = 21;

    /** @var array<string, int> pôle => nombre d'offres */
    public readonly array $departments;

    /** @var array<string, int> compétence (minuscules) => nombre d'offres */
    public readonly array $skillCounts;

    /** @var array<string, string> compétence (minuscules) => libellé tel que saisi */
    public readonly array $skillLabels;

    /**
     * @param array<array-key, array<string, mixed>> $jobs offres publiées, traduites
     */
    public function __construct(public readonly array $jobs)
    {
        $departments = $counts = $labels = [];
        foreach ($jobs as $job) {
            $department = trim(self::text($job['department'] ?? ''));
            if ($department !== '') {
                $departments[$department] = ($departments[$department] ?? 0) + 1;
            }
            foreach (self::skills($job) as $skill) {
                $clean = trim(self::text($skill));
                if ($clean === '') {
                    continue;
                }
                $key = mb_strtolower($clean, 'UTF-8');
                $counts[$key] = ($counts[$key] ?? 0) + 1;
                $labels[$key] ??= $clean;
            }
        }
        $this->departments = $departments;
        $this->skillCounts = $counts;
        $this->skillLabels = $labels;
    }

    /**
     * Compétences mises en avant : jusqu'à 3 par offre (21 étiquettes au plus), plus la compétence filtrée.
     *
     * @return array<string, int>
     */
    public function topSkills(string $selectedSkill): array
    {
        $top = [];
        for ($pass = 0; $pass < 3 && count($top) < self::MAX_SKILL_TAGS; $pass++) {
            foreach ($this->jobs as $job) {
                $list = self::skills($job);
                if (!isset($list[$pass])) {
                    continue;
                }
                $clean = trim(self::text($list[$pass]));
                if ($clean === '') {
                    continue;
                }
                $key = mb_strtolower($clean, 'UTF-8');
                if (!isset($top[$key])) {
                    $top[$key] = $this->skillCounts[$key] ?? 1;
                    if (count($top) >= self::MAX_SKILL_TAGS) {
                        break 2;
                    }
                }
            }
        }
        if ($selectedSkill !== '' && isset($this->skillLabels[$selectedSkill]) && !isset($top[$selectedSkill])) {
            $top[$selectedSkill] = $this->skillCounts[$selectedSkill] ?? 1;
        }

        return $top;
    }

    /**
     * Offres correspondant aux filtres.
     *
     * @return list<array<string, mixed>>
     */
    public function matching(JobFilters $filters): array
    {
        return array_values(array_filter($this->jobs, static function (array $job) use ($filters): bool {
            if ($filters->department !== '' && $filters->department !== 'all' && ($job['department'] ?? '') !== $filters->department) {
                return false;
            }
            if ($filters->skill !== '') {
                $matched = false;
                foreach (self::skills($job) as $skill) {
                    $low = mb_strtolower(trim(self::text($skill)), 'UTF-8');
                    if ($low === $filters->skill || str_contains($low, $filters->skill)) {
                        $matched = true;
                        break;
                    }
                }
                if (!$matched) {
                    return false;
                }
            }
            if ($filters->query !== '') {
                $haystack = mb_strtolower(implode(' ', array_map(
                    static fn(string $field): string => self::text($job[$field] ?? ''),
                    ['title', 'department', 'skills', 'summary', 'location', 'contract_type'],
                )), 'UTF-8');
                if (!str_contains($haystack, mb_strtolower($filters->query, 'UTF-8'))) {
                    return false;
                }
            }

            return true;
        }));
    }

    /**
     * @param array<string, mixed> $job
     *
     * @return array<array-key, mixed>
     */
    private static function skills(array $job): array
    {
        return is_array($job['skills_list'] ?? null) ? $job['skills_list'] : [];
    }

    private static function text(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }
}
