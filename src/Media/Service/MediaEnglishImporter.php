<?php

declare(strict_types=1);

namespace App\Media\Service;

use App\Core\Console\ConsoleOutput;
use App\Localization\Contract\EnglishDataImporterInterface;
use App\Media\Repository\MediaRepository;
use RuntimeException;

/**
 * Ajoute les textes alternatifs anglais manquants des médias depuis data/traductions-en/media.json.
 */
final class MediaEnglishImporter implements EnglishDataImporterInterface
{
    private const string DATA_FILE = '/data/traductions-en/media.json';

    public function __construct(
        private readonly MediaRepository $media,
    ) {
    }

    public function importEnglish(ConsoleOutput $output): void
    {
        $path = dirname(__DIR__, 3) . self::DATA_FILE;
        $raw = is_file($path) ? file_get_contents($path) : false;
        if (!is_string($raw)) {
            throw new RuntimeException('Fichier data/traductions-en/media.json introuvable.');
        }
        $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        $entries = is_array($data) && is_array($data['media'] ?? null) ? $data['media'] : [];

        foreach ($entries as $item) {
            if (!is_array($item) || !is_string($item['sha256'] ?? null) || !is_string($item['alt'] ?? null)) {
                continue;
            }
            $media = $this->media->findBySha256($item['sha256']);
            if ($media === null) {
                continue;
            }
            $existing = $this->media->findAlt($media->id, 'en');
            if ($existing !== null && trim($existing) !== '') {
                $output->info(sprintf('Média #%d (en) : déjà présent', $media->id));
                continue;
            }
            $this->media->upsertTranslation($media->id, 'en', $item['alt']);
            $output->info(sprintf('Média #%d (en) : ajouté', $media->id));
        }
    }
}
