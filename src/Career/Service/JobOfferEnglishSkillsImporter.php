<?php

declare(strict_types=1);

namespace App\Career\Service;

use App\Career\Repository\JobOfferRepository;
use App\Career\Repository\JobOfferTranslationRepository;
use App\Core\Console\ConsoleOutput;
use App\Localization\Contract\EnglishDataImporterInterface;

/**
 * Renseigne les compétences anglaises manquantes des offres depuis data/offres-prod/*.json sans écraser les éditions du dashboard.
 */
final class JobOfferEnglishSkillsImporter implements EnglishDataImporterInterface
{
    private const string DATA_DIR = '/data/offres-prod';

    public function __construct(
        private readonly JobOfferRepository $offers,
        private readonly JobOfferTranslationRepository $translations,
    ) {
    }

    public function importEnglish(ConsoleOutput $output): void
    {
        $files = glob(dirname(__DIR__, 3) . self::DATA_DIR . '/*.json');
        if ($files === false) {
            return;
        }
        sort($files);

        foreach ($files as $file) {
            $this->importFile($file, $output);
        }
    }

    private function importFile(string $file, ConsoleOutput $output): void
    {
        $raw = file_get_contents($file);
        if (!is_string($raw)) {
            return;
        }
        $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($data) || !is_string($data['slug'] ?? null)) {
            return;
        }
        $en = is_array($data['translations']['en'] ?? null) ? $data['translations']['en'] : null;
        $skills = is_array($en) && is_string($en['skills'] ?? null) ? trim($en['skills']) : '';
        if ($skills === '') {
            return;
        }

        $offer = $this->offers->findBySlug($data['slug']);
        if ($offer === null) {
            return;
        }
        $currentEn = $this->translations->findTranslation($offer->id, 'en');
        if ($currentEn === null) {
            return;
        }
        if ($offer->version > 1 && $currentEn->title !== (string) ($en['title'] ?? '')) {
            $output->info(sprintf('Compétences %s (en) : ignorées (offre modifiée depuis le dashboard)', $data['slug']));

            return;
        }
        $updated = $this->translations->updateSkillsIfEmpty($offer->id, 'en', $skills);
        $output->info(sprintf('Compétences %s (en) : %s', $data['slug'], $updated ? 'ajoutées' : 'déjà présentes'));
    }
}
