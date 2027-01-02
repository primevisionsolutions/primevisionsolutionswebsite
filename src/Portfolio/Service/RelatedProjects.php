<?php

declare(strict_types=1);

namespace App\Portfolio\Service;

use App\Portfolio\Entity\Project;
use App\Portfolio\Entity\ProjectTranslation;

/**
 * Sélectionne au plus trois autres réalisations en ligne, en respectant la couleur et l'ordre de /realisations.
 */
final class RelatedProjects
{
    private const int LIMIT = 3;

    /**
     * @param list<Project> $allProjects Liste complète en ligne, dans l'ordre de /realisations.
     * @param array<int, ProjectTranslation> $translations
     * @return list<array{url: string, tone: int, serviceCode: string, name: string, title: string}>
     */
    public function select(Project $current, array $allProjects, array $translations): array
    {
        $rankById = [];
        $projectById = [];
        foreach ($allProjects as $rank => $project) {
            $rankById[$project->id] = $rank;
            $projectById[$project->id] = $project;
        }

        $chosenIds = $this->pickIds($current, $allProjects, $projectById, $translations);
        usort($chosenIds, static fn (int $a, int $b): int => $rankById[$a] <=> $rankById[$b]);

        $items = [];
        foreach ($chosenIds as $id) {
            $project = $projectById[$id];
            $translation = $translations[$id];
            $items[] = [
                'url' => '/realisations/' . $project->slug,
                'tone' => $rankById[$id] % 4,
                'serviceCode' => $project->serviceCode,
                'name' => $translation->name !== '' ? $translation->name : $translation->title,
                'title' => $translation->title !== '' ? $translation->title : $translation->name,
            ];
        }

        return $items;
    }

    /**
     * @param list<Project> $allProjects
     * @param array<int, Project> $projectById
     * @param array<int, ProjectTranslation> $translations
     * @return list<int>
     */
    private function pickIds(Project $current, array $allProjects, array $projectById, array $translations): array
    {
        $chosen = [];
        foreach ($current->relatedProjectIds as $id) {
            if ($id !== $current->id && isset($projectById[$id], $translations[$id]) && !in_array($id, $chosen, true)) {
                $chosen[] = $id;
            }
            if (count($chosen) >= self::LIMIT) {
                return $chosen;
            }
        }

        foreach ($allProjects as $project) {
            if ($project->id !== $current->id && isset($translations[$project->id]) && !in_array($project->id, $chosen, true)) {
                $chosen[] = $project->id;
            }
            if (count($chosen) >= self::LIMIT) {
                return $chosen;
            }
        }

        return $chosen;
    }
}
