<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Content\Enum\FieldType;
use App\Content\Schema\FieldDefinition;
use App\Content\Schema\SchemaLoader;
use App\Content\Service\ContentWriter;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Vérifie que modifier chaque section visible (textes, titres découpés, listes) se reflète à l'affichage.
 */
final class ContentEditableTest extends FunctionalTestCase
{
    /** @var list<string> */
    private const array SKIPPED_PAGES = ['chatbot', 'emails', 'erreurs', 'formulaires', 'newsletter'];

    /**
     * Sections explicitement ignorées sur le GET initial avec leur raison. Toute autre section non vérifiable fait échouer le test.
     *
     * @var array<string, array<string, string>>
     */
    private const array IGNORED_SECTIONS = [
        'accueil' => [
            'clients' => 'Bandeau masqué tant que la table client_logo ne contient aucun logo actif.',
        ],
        'blog' => [
            'cartes' => 'Unité courte (« min ») et libellés « Voir les autres articles » affichés uniquement au-delà de 5 articles publiés (3 en seed).',
        ],
        'article' => [
            'carte_audit' => 'Bloc conditionnel affiché selon la configuration de l’article.',
            'corps' => 'Seul champ (tableau_aria) rendu en attribut aria-label uniquement sur un article contenant un bloc tableau.',
        ],
        'audit' => [
            'valeurs' => 'Affiché uniquement dans les résultats après exécution d’un audit.',
            'pdf' => 'Utilisé uniquement dans le PDF généré.',
            'erreurs' => 'Messages d’erreur affichés uniquement sur échec d’analyse.',
        ],
        'simulateur' => [
            'pdf' => 'Utilisé uniquement dans le PDF généré.',
        ],
        'confidentialite' => [
            'assistant' => 'Affichée seulement quand le chatbot est activé (couverte par ChatbotWindowTest).',
        ],
        'commun' => [
            'tarifs' => 'Utilisé uniquement par templates/site/components/price.html.php, inclus dans aucun gabarit public actuel (à signaler au client).',
        ],
    ];

    /**
     * @var array<string, array<string, string>>
     */
    private const array SECTION_URL_OVERRIDES = [
        'realisation' => [
            'demo_autocare' => '/realisations/automatisation-des-demandes-clients-et-chatbot-ia-pour-un-centre-automobile',
            'demo_nova' => '/realisations/conception-d-une-plateforme-web-premium-pour-un-cabinet-d-architecture',
            'demo_restopilot' => '/realisations/developpement-d-une-application-web-de-gestion-pour-restaurants',
            'demo_mediflow' => '/realisations/refonte-ux-ui-d-une-plateforme-de-gestion-pour-cabinets-medicaux',
        ],
    ];

    /** @var list<string> */
    private array $keysToReset = [];

    protected function setUp(): void
    {
        $this->bootKernel();
    }

    protected function tearDown(): void
    {
        if ($this->keysToReset !== []) {
            $writer = $this->container->get(ContentWriter::class);
            foreach ($this->keysToReset as $key) {
                $writer->resetField($key, 'fr');
            }
            $this->keysToReset = [];
        }
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function pageMappings(): iterable
    {
        $map = [
            'accueil' => '/',
            'services' => '/services',
            'service-web' => '/creation-site-web',
            'service-shop' => '/creation-boutique-en-ligne',
            'service-app' => '/application-sur-mesure',
            'service-mobile' => '/developpement-application-mobile-ios-android',
            'service-ux' => '/design-ui-ux',
            'service-ai' => '/chatbot-ia-et-automatisation',
            'service-data' => '/analyse-ingenierie-donnees-data-science',
            'service-maint' => '/maintenance-site-web',
            'tarifs' => '/tarifs',
            'contact' => '/contact',
            'realisations' => '/realisations',
            'realisation' => '/realisations/{project}',
            'blog' => '/blog',
            'article' => '/blog/{article}',
            'carrieres' => '/carrieres',
            'offre' => '/carrieres/{offer}',
            'audit' => '/audit-gratuit',
            'simulateur' => '/simulateur',
            'simulateur-mobile' => '/simulateur-mobile',
            'configurateur' => '/configurateur-style',
            'demo-ia' => '/demo-ia',
            'agence' => '/about',
            'mentions-legales' => '/mentions-legales',
            'confidentialite' => '/confidentialite',
            'commun' => '/',
        ];

        foreach ($map as $page => $url) {
            if (!in_array($page, self::SKIPPED_PAGES, true)) {
                yield $page => [$page, $url];
            }
        }
    }

    #[DataProvider('pageMappings')]
    public function testEveryVisibleSectionReflectsEditAndResetsCleanly(string $pageCode, string $urlTemplate): void
    {
        $defaultUrl = $this->resolveUrl($urlTemplate);
        $baselineCache = [$defaultUrl => $this->normalizedText($this->get($defaultUrl)->content())];
        $schema = $this->container->get(SchemaLoader::class)->loadPage($pageCode);
        $ignored = self::IGNORED_SECTIONS[$pageCode] ?? [];
        $overrides = self::SECTION_URL_OVERRIDES[$pageCode] ?? [];
        $testedCount = 0;

        foreach ($schema->sections as $section) {
            if (array_key_exists($section->code, $ignored)) {
                continue;
            }
            $url = $overrides[$section->code] ?? $defaultUrl;
            $baselineCache[$url] ??= $this->normalizedText($this->get($url)->content());
            $sentinel = 'PVTEST' . strtoupper(bin2hex(random_bytes(4)));

            $candidate = $this->pickCandidate($section->fields, $baselineCache[$url], $sentinel);
            self::assertNotNull(
                $candidate,
                sprintf('Section %s.%s non vérifiée sur %s et absente de IGNORED_SECTIONS.', $pageCode, $section->code, $url),
            );

            $this->assertRoundTrip($candidate['field']->key, $url, $candidate['value'], $sentinel);
            $testedCount++;
        }

        self::assertGreaterThan(0, $testedCount, "Aucune section vérifiable trouvée pour $pageCode ($defaultUrl).");
    }

    private function assertRoundTrip(string $key, string $url, mixed $newValue, string $sentinel): void
    {
        $this->container->get(ContentWriter::class)->save($key, 'fr', $newValue);
        $this->keysToReset[] = $key;

        $this->bootKernel();
        $modifiedHtml = html_entity_decode($this->get($url)->content(), ENT_QUOTES, 'UTF-8');
        self::assertStringContainsString($sentinel, $modifiedHtml, "Champ $key non affiché sur $url après modification.");

        $this->container->get(ContentWriter::class)->resetField($key, 'fr');
        array_pop($this->keysToReset);

        $this->bootKernel();
        $restoredHtml = html_entity_decode($this->get($url)->content(), ENT_QUOTES, 'UTF-8');
        self::assertStringNotContainsString($sentinel, $restoredHtml, "Champ $key encore présent sur $url après réinitialisation.");
    }

    /**
     * @param array<string, FieldDefinition> $fields
     * @return array{field: FieldDefinition, value: mixed}|null
     */
    private function pickCandidate(array $fields, string $plainText, string $sentinel): ?array
    {
        foreach ($fields as $field) {
            if (in_array($field->type, [FieldType::Text, FieldType::Textarea], true)
                && $this->isTestableText($field->default, $plainText, $field->max, $sentinel)) {
                return ['field' => $field, 'value' => $sentinel];
            }
        }
        foreach ($fields as $field) {
            if ($field->type !== FieldType::List || !is_array($field->default) || $field->default === []) {
                continue;
            }
            $mutated = $this->mutateFirstVisibleListItem($field->default, $plainText, $sentinel);
            if ($mutated !== null) {
                return ['field' => $field, 'value' => $mutated];
            }
        }

        return null;
    }

    /**
     * @param array<mixed> $list
     * @return array<mixed>|null
     */
    private function mutateFirstVisibleListItem(array $list, string $plainText, string $sentinel): ?array
    {
        foreach ($list as $idx => $item) {
            if (is_string($item) && $this->isTestableText($item, $plainText, null, $sentinel)) {
                $list[$idx] = $sentinel;

                return $list;
            }
            if (!is_array($item)) {
                continue;
            }
            $mutatedItem = $this->mutateFirstVisibleSubfield($item, $plainText, $sentinel);
            if ($mutatedItem !== null) {
                $list[$idx] = $mutatedItem;

                return $list;
            }
        }

        return null;
    }

    /**
     * @param array<mixed> $item
     * @return array<mixed>|null
     */
    private function mutateFirstVisibleSubfield(array $item, string $plainText, string $sentinel): ?array
    {
        foreach ($item as $key => $value) {
            if (in_array($key, ['code', 'url', 'href', 'prix', 'min', 'max', 'semaines'], true)) {
                continue;
            }
            if (is_string($value) && $this->isTestableText($value, $plainText, null, $sentinel)) {
                $item[$key] = $sentinel;

                return $item;
            }
            if (is_array($value) && is_string($value['label'] ?? null)
                && $this->isTestableText($value['label'], $plainText, null, $sentinel)) {
                $item[$key]['label'] = $sentinel;

                return $item;
            }
        }

        return null;
    }

    private function isTestableText(mixed $default, string $plainText, ?int $max, string $sentinel): bool
    {
        if (!is_string($default)) {
            return false;
        }
        $normalized = $this->collapseWhitespace($default);
        if (mb_strlen($normalized, 'UTF-8') < 4 || str_contains($normalized, '{') || str_contains($normalized, '}')) {
            return false;
        }
        if ($max !== null && strlen($sentinel) > $max) {
            return false;
        }

        return str_contains($plainText, $normalized);
    }

    private function normalizedText(string $html): string
    {
        $withoutTags = strip_tags($html);
        $decoded = html_entity_decode($withoutTags, ENT_QUOTES, 'UTF-8');

        return $this->collapseWhitespace($decoded);
    }

    private function collapseWhitespace(string $text): string
    {
        $collapsed = preg_replace('/\s+/u', ' ', $text);

        return trim(is_string($collapsed) ? $collapsed : $text);
    }

    private function resolveUrl(string $template): string
    {
        $tables = [
            '{project}' => 'project',
            '{article}' => 'article',
            '{offer}' => 'job_offer',
        ];
        foreach ($tables as $placeholder => $table) {
            if (str_contains($template, $placeholder)) {
                $row = $this->db->fetchOne("SELECT slug FROM {$table} WHERE status = 'published' AND published_at <= UTC_TIMESTAMP() LIMIT 1");
                self::assertNotNull($row);

                return str_replace($placeholder, (string) $row['slug'], $template);
            }
        }

        return $template;
    }
}
