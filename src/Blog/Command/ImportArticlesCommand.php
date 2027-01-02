<?php

declare(strict_types=1);

namespace App\Blog\Command;

use App\Blog\Block\ArticleBlockCodec;
use App\Blog\Block\ArticleBlockFactory;
use App\Blog\Block\ArticleBlockInterface;
use App\Blog\Entity\Article;
use App\Blog\Repository\ArticleRepository;
use App\Blog\Repository\ArticleTranslationRepository;
use App\Blog\Repository\PublishedArticleRepository;
use App\Blog\Service\ReadingTime;
use App\Content\Contract\TokenValidatorInterface;
use App\Core\Console\CommandInterface;
use App\Core\Console\ConsoleOutput;
use App\Core\Database\Database;
use App\Shared\Enum\PublicationStatus;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use RuntimeException;

/**
 * Importe les articles de production depuis data/articles-prod/*.json sans écraser ceux modifiés depuis le dashboard.
 *
 * @phpstan-type ImportTranslation array{title: string, seo_title: ?string, summary: string, body_json: string}
 * @phpstan-type ImportEntry array{slug: string, date: string, topic: string, service_code: ?string, related: list<string>, translations: array<string, ImportTranslation>, reading_minutes: int}
 */
final class ImportArticlesCommand implements CommandInterface
{
    private const string DATA_DIR = '/data/articles-prod';
    private const int MAX_RELATED = 3;

    public function __construct(
        private readonly Database $database,
        private readonly ArticleRepository $articles,
        private readonly ArticleTranslationRepository $translations,
        private readonly PublishedArticleRepository $published,
        private readonly ArticleBlockFactory $factory,
        private readonly ArticleBlockCodec $codec,
        private readonly ReadingTime $readingTime,
        private readonly TokenValidatorInterface $tokens,
    ) {
    }

    public function name(): string
    {
        return 'app:import:articles';
    }

    public function description(): string
    {
        return 'Importe ou met à jour les articles de production depuis data/articles-prod/*.json (idempotent).';
    }

    /** @param list<string> $arguments */
    public function run(array $arguments, ConsoleOutput $output): int
    {
        $entries = $this->loadEntries();
        if ($entries === []) {
            $output->info('Aucun fichier trouvé dans data/articles-prod.');

            return 0;
        }
        $this->database->transaction(fn () => $this->importAll($entries, $output));
        return 0;
    }

    /** @param list<ImportEntry> $entries */
    private function importAll(array $entries, ConsoleOutput $output): void
    {
        $skipped = [];
        $inserted = [];
        $existingMap = [];
        foreach ($entries as $entry) {
            $existing = $this->articles->findBySlug($entry['slug']);
            if ($existing !== null && $this->translations->hasRevisions($existing->id)) {
                $skipped[$entry['slug']] = true;
                $output->info(sprintf('Article %s : ignoré (modifié depuis le dashboard)', $entry['slug']));
                continue;
            }
            if ($existing === null) {
                $inserted[$entry['slug']] = $this->insertArticle($entry);
            } else {
                $existingMap[$entry['slug']] = $existing;
            }
        }

        $idsBySlug = $this->published->findIdsBySlugs(array_column($entries, 'slug'));
        foreach ($entries as $entry) {
            if (isset($skipped[$entry['slug']])) {
                continue;
            }
            $relatedIds = $this->resolveRelatedIds($entry['slug'], $entry['related'], $idsBySlug);
            if (isset($inserted[$entry['slug']])) {
                if ($relatedIds !== []) {
                    $this->articles->updateWithVersion($inserted[$entry['slug']], 1, $this->buildRow($entry, null, null, $relatedIds));
                }
                $output->info(sprintf('Article %s : ajouté', $entry['slug']));
                continue;
            }
            $this->syncExisting($existingMap[$entry['slug']], $entry, $relatedIds, $output);
        }
    }

    /** @return list<ImportEntry> */
    private function loadEntries(): array
    {
        $files = glob(dirname(__DIR__, 3) . self::DATA_DIR . '/*.json');
        if ($files === false || $files === []) {
            return [];
        }
        sort($files);

        return array_map(fn (string $file): array => $this->parseFile($file), $files);
    }

    /** @return ImportEntry */
    private function parseFile(string $file): array
    {
        $raw = file_get_contents($file);
        if ($raw === false) {
            throw new RuntimeException(sprintf('Impossible de lire %s.', $file));
        }
        $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($data) || !is_string($data['slug'] ?? null) || !is_string($data['date'] ?? null) || !is_string($data['topic'] ?? null)) {
            throw new InvalidArgumentException(sprintf('Structure invalide dans %s.', $file));
        }

        $translations = [];
        $frBlocks = [];
        foreach (is_array($data['translations'] ?? null) ? $data['translations'] : [] as $locale => $tr) {
            if (!is_string($locale) || !is_array($tr)) {
                continue;
            }
            $blocks = $this->buildValidatedBlocks($tr['blocks'] ?? [], $data['slug'], $locale);
            $frBlocks = $locale === 'fr' ? $blocks : $frBlocks;
            $seo = is_string($tr['seo_title'] ?? null) && $tr['seo_title'] !== '' ? $tr['seo_title'] : null;
            $translations[$locale] = ['title' => (string) ($tr['title'] ?? ''), 'seo_title' => $seo, 'summary' => (string) ($tr['summary'] ?? ''), 'body_json' => $this->codec->encode($blocks)];
        }
        $service = is_string($data['service_code'] ?? null) && $data['service_code'] !== '' ? $data['service_code'] : null;
        $related = array_values(array_filter(is_array($data['related'] ?? null) ? $data['related'] : [], static fn (mixed $v): bool => is_string($v) && $v !== ''));

        return ['slug' => $data['slug'], 'date' => $data['date'], 'topic' => $data['topic'], 'service_code' => $service, 'related' => $related, 'translations' => $translations, 'reading_minutes' => $this->readingTime->fromBlocks($frBlocks)];
    }

    /** @return list<ArticleBlockInterface> */
    private function buildValidatedBlocks(mixed $rawBlocks, string $slug, string $locale): array
    {
        if (!is_array($rawBlocks)) {
            throw new InvalidArgumentException(sprintf('Blocs invalides pour %s/%s.', $slug, $locale));
        }
        $blocks = [];
        foreach ($rawBlocks as $spec) {
            if (!is_array($spec) || !is_string($spec['type'] ?? null) || !is_array($spec['data'] ?? null)) {
                throw new InvalidArgumentException(sprintf('Bloc mal formé pour %s/%s.', $slug, $locale));
            }
            $block = $this->factory->build($spec['type'], $spec['data']);
            if ($block !== null) {
                $this->tokens->assertKnownTokens($block->plainText());
                $blocks[] = $block;
            }
        }

        return $blocks;
    }

    /** @param ImportEntry $entry */
    private function insertArticle(array $entry): int
    {
        $articleId = $this->articles->insert($this->buildRow($entry, null, null, []));
        foreach ($entry['translations'] as $locale => $tr) {
            $this->translations->upsertTranslation($articleId, $locale, $tr['title'], $tr['summary'], $tr['body_json'], $tr['seo_title']);
        }
        return $articleId;
    }

    /**
     * @param ImportEntry $entry
     * @param list<int> $relatedIds
     */
    private function syncExisting(Article $existing, array $entry, array $relatedIds, ConsoleOutput $output): void
    {
        $target = $this->buildRow($entry, $existing->coverMediaId, $existing->authorId, $relatedIds);
        $metaChanged = $existing->topic->value !== $target['topic'] || $existing->status->value !== $target['status']
            || $existing->publishedAt !== $target['published_at'] || $existing->serviceCode !== $target['service_code']
            || $existing->relatedArticleIds !== $relatedIds || !$existing->isIndexable || !$existing->everPublished
            || $existing->readingMinutes !== (int) $target['reading_minutes'];
        $changedLocales = [];
        foreach ($entry['translations'] as $locale => $tr) {
            $cur = $this->translations->findTranslation($existing->id, $locale);
            if ($cur === null || $cur->title !== $tr['title'] || $cur->summary !== $tr['summary'] || $cur->bodyJson !== $tr['body_json'] || $cur->seoTitle !== $tr['seo_title']) {
                $changedLocales[] = $locale;
            }
        }
        if (!$metaChanged && $changedLocales === []) {
            $output->info(sprintf('Article %s : inchangé', $entry['slug']));

            return;
        }
        if ($metaChanged && !$this->articles->updateWithVersion($existing->id, $existing->version, $target)) {
            throw new RuntimeException(sprintf('Conflit de version sur %s.', $entry['slug']));
        }
        foreach ($changedLocales as $locale) {
            $tr = $entry['translations'][$locale];
            $this->translations->upsertTranslation($existing->id, $locale, $tr['title'], $tr['summary'], $tr['body_json'], $tr['seo_title']);
        }
        $output->info(sprintf('Article %s : mis à jour', $entry['slug']));
    }

    /**
     * @param ImportEntry $entry
     * @param list<int> $relatedIds
     * @return array<string, mixed>
     */
    private function buildRow(array $entry, ?int $coverMediaId, ?int $authorId, array $relatedIds): array
    {
        $publishedAt = (new DateTimeImmutable($entry['date'] . ' 12:00:00', new DateTimeZone('Europe/Paris')))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');

        return [
            'slug' => $entry['slug'], 'topic' => $entry['topic'], 'status' => PublicationStatus::Published->value,
            'published_at' => $publishedAt, 'cover_media_id' => $coverMediaId, 'service_code' => $entry['service_code'],
            'author_id' => $authorId, 'related_article_ids' => (string) json_encode($relatedIds, JSON_THROW_ON_ERROR),
            'is_indexable' => 1, 'ever_published' => 1, 'reading_minutes' => $entry['reading_minutes'],
        ];
    }

    /**
     * @param list<string> $relatedSlugs
     * @param array<string, int> $idsBySlug
     * @return list<int>
     */
    private function resolveRelatedIds(string $currentSlug, array $relatedSlugs, array $idsBySlug): array
    {
        $ids = [];
        foreach ($relatedSlugs as $slug) {
            if ($slug !== $currentSlug && isset($idsBySlug[$slug]) && !in_array($idsBySlug[$slug], $ids, true)) {
                $ids[] = $idsBySlug[$slug];
                if (count($ids) >= self::MAX_RELATED) {
                    break;
                }
            }
        }

        return $ids;
    }
}
