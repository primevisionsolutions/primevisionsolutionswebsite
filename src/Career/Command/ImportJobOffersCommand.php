<?php

declare(strict_types=1);

namespace App\Career\Command;

use App\Career\Entity\JobOffer;
use App\Career\Enum\JobOfferStatus;
use App\Career\Form\JobOfferValidator;
use App\Career\Repository\JobOfferRepository;
use App\Career\Repository\JobOfferTranslationRepository;
use App\Content\Contract\TokenValidatorInterface;
use App\Core\Console\CommandInterface;
use App\Core\Console\ConsoleOutput;
use App\Core\Database\Database;
use App\Core\Security\HtmlSanitizer;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use RuntimeException;

/**
 * Importe les offres d'emploi de production depuis data/offres-prod/*.json sans écraser celles modifiées depuis le dashboard.
 *
 * @phpstan-type ImportOfferTranslation array{title: string, seo_title: ?string, department: string, contract_type: string, location: string, remote_policy: string, work_hours: string, salary: string, experience: string, skills: string, summary: string, description_html: string, missions: list<string>, profile: list<string>, benefits: list<string>}
 * @phpstan-type ImportOfferEntry array{slug: string, reference: string, skills: string, is_featured: bool, published_at: string, translations: array<string, ImportOfferTranslation>}
 */
final class ImportJobOffersCommand implements CommandInterface
{
    private const string DATA_DIR = '/data/offres-prod';

    public function __construct(
        private readonly Database $database,
        private readonly JobOfferRepository $offers,
        private readonly JobOfferTranslationRepository $translations,
        private readonly HtmlSanitizer $sanitizer,
        private readonly TokenValidatorInterface $tokens,
    ) {
    }

    public function name(): string
    {
        return 'app:import:job-offers';
    }

    public function description(): string
    {
        return 'Importe ou met à jour les offres d’emploi de production depuis data/offres-prod/*.json (idempotent).';
    }

    /** @param list<string> $arguments */
    public function run(array $arguments, ConsoleOutput $output): int
    {
        $entries = $this->loadEntries();
        if ($entries === []) {
            $output->info('Aucun fichier trouvé dans data/offres-prod.');

            return 0;
        }
        $this->database->transaction(fn () => $this->importAll($entries, $output));

        return 0;
    }

    /** @param list<ImportOfferEntry> $entries */
    private function importAll(array $entries, ConsoleOutput $output): void
    {
        foreach ($entries as $entry) {
            $existing = $this->offers->findBySlug($entry['slug']);
            if ($existing === null) {
                $this->insertOffer($entry);
                $output->info(sprintf('Offre %s : ajoutée', $entry['slug']));
                continue;
            }
            $this->syncExisting($existing, $entry, $output);
        }
    }

    /** @return list<ImportOfferEntry> */
    private function loadEntries(): array
    {
        $files = glob(dirname(__DIR__, 3) . self::DATA_DIR . '/*.json');
        if ($files === false || $files === []) {
            return [];
        }
        sort($files);

        return array_map(fn (string $file): array => $this->parseFile($file), $files);
    }

    /** @return ImportOfferEntry */
    private function parseFile(string $file): array
    {
        $raw = file_get_contents($file);
        if (!is_string($raw)) {
            throw new RuntimeException(sprintf('Impossible de lire %s.', $file));
        }
        $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($data) || !is_string($data['slug'] ?? null) || !is_string($data['published_at'] ?? null) || !is_array($data['translations'] ?? null)) {
            throw new InvalidArgumentException(sprintf('Structure invalide dans %s.', $file));
        }
        $skills = is_string($data['skills'] ?? null) ? $data['skills'] : '';
        if (mb_strlen($skills, 'UTF-8') > JobOfferValidator::MAX_SKILLS) {
            throw new InvalidArgumentException(sprintf('Compétences trop longues pour %s.', $data['slug']));
        }
        $reference = is_string($data['reference'] ?? null) ? $data['reference'] : '';
        $this->tokens->assertKnownTokens($reference);
        $this->tokens->assertKnownTokens($skills);
        $translations = [];
        foreach ($data['translations'] as $locale => $tr) {
            if (is_string($locale) && is_array($tr)) {
                $translations[$locale] = $this->parseTranslation($tr, $locale === 'fr' ? $skills : '', $data['slug'] . '/' . $locale);
            }
        }

        return ['slug' => $data['slug'], 'reference' => $reference, 'skills' => $skills, 'is_featured' => (bool) ($data['is_featured'] ?? false), 'published_at' => $data['published_at'], 'translations' => $translations];
    }

    /**
     * @param array<mixed> $tr
     * @return ImportOfferTranslation
     */
    private function parseTranslation(array $tr, string $fallbackSkills, string $label): array
    {
        $seo = is_string($tr['seo_title'] ?? null) && trim($tr['seo_title']) !== '' ? $tr['seo_title'] : null;
        $skills = is_string($tr['skills'] ?? null) ? $tr['skills'] : $fallbackSkills;
        if (mb_strlen($skills, 'UTF-8') > JobOfferValidator::MAX_SKILLS) {
            throw new InvalidArgumentException(sprintf('Compétences trop longues pour %s.', $label));
        }
        $descriptionHtml = $this->sanitizer->sanitize(is_string($tr['description_html'] ?? null) ? $tr['description_html'] : '');
        $fields = [
            'title' => (string) ($tr['title'] ?? ''), 'department' => (string) ($tr['department'] ?? ''),
            'contract_type' => (string) ($tr['contract_type'] ?? ''), 'location' => (string) ($tr['location'] ?? ''),
            'remote_policy' => (string) ($tr['remote_policy'] ?? ''), 'work_hours' => (string) ($tr['work_hours'] ?? ''),
            'salary' => (string) ($tr['salary'] ?? ''), 'experience' => (string) ($tr['experience'] ?? ''),
            'skills' => $skills, 'summary' => (string) ($tr['summary'] ?? ''),
        ];
        $missions = $this->stringList($tr['missions'] ?? []);
        $profile = $this->stringList($tr['profile'] ?? []);
        $benefits = $this->stringList($tr['benefits'] ?? []);
        foreach ([...array_values($fields), $seo ?? '', $descriptionHtml, ...$missions, ...$profile, ...$benefits] as $text) {
            $this->tokens->assertKnownTokens($text);
        }

        return [...$fields, 'seo_title' => $seo, 'description_html' => $descriptionHtml, 'missions' => $missions, 'profile' => $profile, 'benefits' => $benefits];
    }

    /** @return list<string> */
    private function stringList(mixed $value): array
    {
        return is_array($value) ? array_values(array_filter($value, static fn (mixed $v): bool => is_string($v) && trim($v) !== '')) : [];
    }

    /** @param ImportOfferEntry $entry */
    private function insertOffer(array $entry): void
    {
        $offerId = $this->offers->insert($this->buildRow($entry));
        foreach ($entry['translations'] as $locale => $tr) {
            $this->translations->upsertTranslation($offerId, $locale, $this->buildTranslationPayload($tr));
        }
    }

    /** @param ImportOfferEntry $entry */
    private function syncExisting(JobOffer $existing, array $entry, ConsoleOutput $output): void
    {
        $target = $this->buildRow($entry);
        $metaChanged = $existing->reference !== $target['reference'] || $existing->skills !== $target['skills']
            || $existing->isFeatured !== $entry['is_featured'] || $existing->status !== JobOfferStatus::Published
            || $existing->publishedAt !== $target['published_at'] || !$existing->isIndexable || !$existing->everPublished;
        $changedLocales = $this->changedLocales($existing->id, $entry['translations']);
        if (!$metaChanged && $changedLocales === []) {
            $output->info(sprintf('Offre %s : inchangé', $entry['slug']));

            return;
        }
        if ($existing->version > 1) {
            $output->info(sprintf('Offre %s : ignorée (modifiée depuis le dashboard)', $entry['slug']));

            return;
        }
        if ($metaChanged && !$this->offers->updateWithVersion($existing->id, $existing->version, $target)) {
            throw new RuntimeException(sprintf('Conflit de version sur %s.', $entry['slug']));
        }
        foreach ($changedLocales as $locale) {
            $this->translations->upsertTranslation($existing->id, $locale, $this->buildTranslationPayload($entry['translations'][$locale]));
        }
        $output->info(sprintf('Offre %s : mise à jour', $entry['slug']));
    }

    /**
     * @param array<string, ImportOfferTranslation> $translations
     * @return list<string>
     */
    private function changedLocales(int $offerId, array $translations): array
    {
        $changed = [];
        foreach ($translations as $locale => $tr) {
            $cur = $this->translations->findTranslation($offerId, $locale);
            if ($cur === null || $cur->title !== $tr['title'] || $cur->department !== $tr['department']
                || $cur->contractType !== $tr['contract_type'] || $cur->location !== $tr['location']
                || $cur->remotePolicy !== $tr['remote_policy'] || $cur->workHours !== $tr['work_hours']
                || $cur->salary !== $tr['salary'] || $cur->experience !== $tr['experience'] || $cur->skills !== $tr['skills']
                || $cur->summary !== $tr['summary'] || $cur->descriptionHtml !== $tr['description_html']
                || $cur->missions !== $tr['missions'] || $cur->profile !== $tr['profile']
                || $cur->benefits !== $tr['benefits'] || $cur->seoTitle !== $tr['seo_title']
            ) {
                $changed[] = $locale;
            }
        }

        return $changed;
    }

    /**
     * @param ImportOfferEntry $entry
     * @return array<string, mixed>
     */
    private function buildRow(array $entry): array
    {
        $publishedAt = (new DateTimeImmutable($entry['published_at'] . ' 12:00:00', new DateTimeZone('Europe/Paris')))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');

        return [
            'slug' => $entry['slug'], 'reference' => $entry['reference'], 'skills' => $entry['skills'],
            'is_featured' => $entry['is_featured'] ? 1 : 0, 'status' => JobOfferStatus::Published->value,
            'published_at' => $publishedAt, 'is_indexable' => 1, 'ever_published' => 1,
        ];
    }

    /**
     * @param ImportOfferTranslation $tr
     * @return array<string, mixed>
     */
    private function buildTranslationPayload(array $tr): array
    {
        $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR;

        return [
            'title' => $tr['title'], 'department' => $tr['department'], 'contract_type' => $tr['contract_type'],
            'location' => $tr['location'], 'remote_policy' => $tr['remote_policy'], 'work_hours' => $tr['work_hours'],
            'salary' => $tr['salary'], 'experience' => $tr['experience'], 'skills' => $tr['skills'], 'summary' => $tr['summary'],
            'description_html' => $tr['description_html'], 'missions_json' => json_encode($tr['missions'], $flags),
            'profile_json' => json_encode($tr['profile'], $flags), 'benefits_json' => json_encode($tr['benefits'], $flags),
            'seo_title' => $tr['seo_title'],
        ];
    }
}
