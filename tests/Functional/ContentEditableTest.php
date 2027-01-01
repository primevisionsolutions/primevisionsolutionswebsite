<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Content\Enum\FieldType;
use App\Content\Schema\FieldDefinition;
use App\Content\Schema\SchemaLoader;
use App\Content\Service\ContentWriter;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Vérifie que modifier un champ texte de chaque section se reflète à l'affichage puis revient à l'origine.
 */
final class ContentEditableTest extends FunctionalTestCase
{
    /** @var list<string> */
    private const array SKIPPED_PAGES = ['emails', 'erreurs', 'formulaires', 'newsletter'];

    /**
     * Sections non rendues sur le GET initial (autres réalisations, PDF, résultats dynamiques).
     *
     * @var array<string, list<string>>
     */
    private const array CONDITIONAL_SECTIONS = [
        'realisation' => ['demo_nova', 'demo_restopilot', 'demo_autocare', 'demo_mediflow'],
        'article' => ['carte_audit'],
        'audit' => ['valeurs', 'pdf', 'erreurs'],
        'simulateur' => ['pdf'],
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
        $url = $this->resolveUrl($urlTemplate);
        $baseline = $this->get($url)->content();
        self::assertNotSame('', $baseline, "HTML vide sur $url");

        $schema = $this->container->get(SchemaLoader::class)->loadPage($pageCode);
        $testedCount = 0;

        $skippedSections = self::CONDITIONAL_SECTIONS[$pageCode] ?? [];
        foreach ($schema->sections as $section) {
            if (in_array($section->code, $skippedSections, true)) {
                continue;
            }
            $field = $this->pickVisibleTextField($section->fields, $baseline);
            if ($field === null) {
                continue;
            }

            $sentinel = 'PVTEST' . strtoupper(bin2hex(random_bytes(4)));
            if ($field->max !== null && strlen($sentinel) > $field->max) {
                continue;
            }

            $writer = $this->container->get(ContentWriter::class);
            $writer->save($field->key, 'fr', $sentinel);
            $this->keysToReset[] = $field->key;

            $this->bootKernel();
            $modifiedHtml = $this->get($url)->content();
            self::assertStringContainsString($sentinel, $modifiedHtml, "Champ {$field->key} non affiché sur $url après modification.");

            $this->container->get(ContentWriter::class)->resetField($field->key, 'fr');
            array_pop($this->keysToReset);

            $this->bootKernel();
            $restoredHtml = $this->get($url)->content();
            self::assertStringNotContainsString($sentinel, $restoredHtml, "Champ {$field->key} encore présent sur $url après réinitialisation.");
            $testedCount++;
        }

        self::assertGreaterThan(0, $testedCount, "Aucune section vérifiable trouvée pour $pageCode ($url).");
    }

    /**
     * @param array<string, FieldDefinition> $fields
     */
    private function pickVisibleTextField(array $fields, string $html): ?FieldDefinition
    {
        foreach ($fields as $field) {
            if (!in_array($field->type, [FieldType::Text, FieldType::Textarea], true)) {
                continue;
            }
            if (!is_string($field->default) || mb_strlen(trim($field->default), 'UTF-8') < 4) {
                continue;
            }
            if (str_contains($field->default, '{') || str_contains($field->default, '}')) {
                continue;
            }
            if (str_contains($html, $field->default)) {
                return $field;
            }
        }

        return null;
    }

    private function resolveUrl(string $template): string
    {
        if (str_contains($template, '{project}')) {
            $row = $this->db->fetchOne("SELECT slug FROM project WHERE status = 'published' AND published_at <= UTC_TIMESTAMP() LIMIT 1");
            self::assertNotNull($row);

            return str_replace('{project}', (string) $row['slug'], $template);
        }
        if (str_contains($template, '{article}')) {
            $row = $this->db->fetchOne("SELECT slug FROM article WHERE status = 'published' AND published_at <= UTC_TIMESTAMP() LIMIT 1");
            self::assertNotNull($row);

            return str_replace('{article}', (string) $row['slug'], $template);
        }
        if (str_contains($template, '{offer}')) {
            $row = $this->db->fetchOne("SELECT slug FROM job_offer WHERE status = 'published' AND published_at <= UTC_TIMESTAMP() LIMIT 1");
            self::assertNotNull($row);

            return str_replace('{offer}', (string) $row['slug'], $template);
        }

        return $template;
    }
}
