<?php

declare(strict_types=1);

namespace App\Portfolio\Service;

use App\Core\Console\ConsoleOutput;
use App\Localization\Contract\EnglishDataImporterInterface;
use App\Portfolio\Repository\ProjectRepository;
use App\Portfolio\Repository\ProjectTranslationRepository;
use RuntimeException;

/**
 * Ajoute les traductions anglaises manquantes des réalisations depuis data/traductions-en/projects.json.
 */
final class ProjectEnglishImporter implements EnglishDataImporterInterface
{
    private const string DATA_FILE = '/data/traductions-en/projects.json';

    public function __construct(
        private readonly ProjectRepository $projects,
        private readonly ProjectTranslationRepository $translations,
    ) {
    }

    public function importEnglish(ConsoleOutput $output): void
    {
        $path = dirname(__DIR__, 3) . self::DATA_FILE;
        $raw = is_file($path) ? file_get_contents($path) : false;
        if (!is_string($raw)) {
            throw new RuntimeException('Fichier data/traductions-en/projects.json introuvable.');
        }
        $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        $entries = is_array($data) && is_array($data['projects'] ?? null) ? $data['projects'] : [];

        foreach ($entries as $slug => $tr) {
            if (!is_string($slug) || !is_array($tr)) {
                continue;
            }
            $project = $this->projects->findBySlug($slug);
            if ($project === null) {
                $output->info(sprintf('Réalisation %s (en) : absente', $slug));
                continue;
            }
            if ($this->translations->findTranslation($project->id, 'en') !== null) {
                $output->info(sprintf('Réalisation %s (en) : déjà présente', $slug));
                continue;
            }
            $this->translations->upsertTranslation($project->id, 'en', $this->buildPayload($tr));
            $output->info(sprintf('Réalisation %s (en) : ajoutée', $slug));
        }
    }

    /**
     * @param array<mixed, mixed> $tr
     * @return array<string, mixed>
     */
    private function buildPayload(array $tr): array
    {
        $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR;

        return [
            'name' => (string) ($tr['name'] ?? ''),
            'title' => (string) ($tr['title'] ?? ''),
            'sector' => (string) ($tr['sector'] ?? ''),
            'duration' => (string) ($tr['duration'] ?? ''),
            'summary' => (string) ($tr['summary'] ?? ''),
            'card_text' => (string) ($tr['card_text'] ?? ''),
            'context_html' => (string) ($tr['context_html'] ?? ''),
            'approach_html' => (string) ($tr['approach_html'] ?? ''),
            'approach_points_json' => json_encode(is_array($tr['approach_points'] ?? null) ? array_values($tr['approach_points']) : [], $flags),
            'solution_json' => json_encode(is_array($tr['solution'] ?? null) ? array_values($tr['solution']) : [], $flags),
            'contents_json' => json_encode(is_array($tr['contents'] ?? null) ? array_values($tr['contents']) : [], $flags),
            'disclaimer' => is_string($tr['disclaimer'] ?? null) ? $tr['disclaimer'] : null,
            'seo_title' => is_string($tr['seo_title'] ?? null) ? $tr['seo_title'] : null,
        ];
    }
}
