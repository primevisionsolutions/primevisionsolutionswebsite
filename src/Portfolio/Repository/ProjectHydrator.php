<?php

declare(strict_types=1);

namespace App\Portfolio\Repository;

use App\Portfolio\Entity\Project;
use App\Portfolio\Entity\ProjectTranslation;
use App\Portfolio\Enum\ProjectKind;
use App\Shared\Enum\PublicationStatus;

/**
 * Transforme les lignes SQL en entités Project et ProjectTranslation typées.
 */
final class ProjectHydrator
{
    /**
     * @param array<string, mixed> $row
     */
    public function hydrateProject(array $row): Project
    {
        return new Project(
            id: (int) $row['id'],
            slug: (string) $row['slug'],
            kind: ProjectKind::tryFrom((string) ($row['kind'] ?? '')) ?? ProjectKind::Prototype,
            serviceCode: (string) ($row['service_code'] ?? ''),
            year: $row['year'] !== null ? (int) $row['year'] : null,
            duration: $row['duration'] !== null ? (string) $row['duration'] : null,
            position: (int) ($row['position'] ?? 0),
            status: PublicationStatus::tryFrom((string) ($row['status'] ?? '')) ?? PublicationStatus::Draft,
            publishedAt: $row['published_at'] !== null ? (string) $row['published_at'] : null,
            coverMediaId: $row['cover_media_id'] !== null ? (int) $row['cover_media_id'] : null,
            galleryIds: $this->decodeIds((string) ($row['gallery_json'] ?? '[]')),
            liveUrl: $row['live_url'] !== null ? (string) $row['live_url'] : null,
            demoKey: $row['demo_key'] !== null ? (string) $row['demo_key'] : null,
            technologies: $this->decodeStrings((string) ($row['technologies_json'] ?? '[]')),
            relatedArticleIds: $this->decodeIds((string) ($row['related_article_ids'] ?? '[]')),
            relatedProjectIds: $this->decodeIds((string) ($row['related_project_ids'] ?? '[]')),
            isFeatured: (int) ($row['is_featured'] ?? 0) === 1,
            isIndexable: (int) ($row['is_indexable'] ?? 1) === 1,
            everPublished: (int) ($row['ever_published'] ?? 0) === 1,
            version: (int) ($row['version'] ?? 1),
            createdAt: (string) $row['created_at'],
            updatedAt: (string) $row['updated_at'],
        );
    }

    /**
     * @param array<string, mixed> $row
     */
    public function hydrateTranslation(array $row): ProjectTranslation
    {
        $contextHtml = (string) ($row['context_html'] ?? '');
        if ($contextHtml === '') {
            $contextHtml = (string) ($row['challenge_html'] ?? '');
        }

        return new ProjectTranslation(
            projectId: (int) $row['project_id'],
            locale: (string) $row['locale'],
            name: (string) ($row['name'] ?? ''),
            title: (string) ($row['title'] ?? ''),
            sector: (string) ($row['sector'] ?? ''),
            summary: (string) ($row['summary'] ?? ''),
            contextHtml: $contextHtml,
            approachHtml: (string) ($row['approach_html'] ?? ''),
            approachPoints: $this->decodeStrings((string) ($row['approach_points_json'] ?? '[]')),
            solution: $this->decodeSolution((string) ($row['solution_json'] ?? '[]')),
            results: $this->decodeStrings((string) ($row['results_json'] ?? '[]')),
            contents: $this->decodeStrings((string) ($row['contents_json'] ?? '[]')),
            disclaimer: (string) ($row['disclaimer'] ?? ''),
            seoTitle: $row['seo_title'] !== null ? (string) $row['seo_title'] : null,
            createdAt: (string) $row['created_at'],
            updatedAt: (string) $row['updated_at'],
        );
    }

    /**
     * @return list<int>
     */
    private function decodeIds(string $json): array
    {
        $decoded = json_decode($json, true);
        if (!is_array($decoded)) {
            return [];
        }
        $ids = [];
        foreach ($decoded as $value) {
            if (is_int($value) || (is_string($value) && ctype_digit($value))) {
                $id = (int) $value;
                if ($id > 0) {
                    $ids[] = $id;
                }
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * @return list<string>
     */
    private function decodeStrings(string $json): array
    {
        $decoded = json_decode($json, true);
        if (!is_array($decoded)) {
            return [];
        }
        $items = [];
        foreach ($decoded as $value) {
            if (is_string($value) && trim($value) !== '') {
                $items[] = $value;
            }
        }

        return $items;
    }

    /**
     * @return list<array{title: string, text: string}>
     */
    private function decodeSolution(string $json): array
    {
        $decoded = json_decode($json, true);
        if (!is_array($decoded)) {
            return [];
        }
        $items = [];
        foreach ($decoded as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $title = trim((string) ($entry['title'] ?? ''));
            $text = trim((string) ($entry['text'] ?? ''));
            if ($title !== '' || $text !== '') {
                $items[] = ['title' => $title, 'text' => $text];
            }
        }

        return $items;
    }
}
