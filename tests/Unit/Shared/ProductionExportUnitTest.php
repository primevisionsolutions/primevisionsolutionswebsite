<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared;

use App\Shared\Export\ProductionContentInspector;
use App\Shared\Export\ProductionTablePolicy;
use PHPUnit\Framework\TestCase;

/**
 * Vérifie la politique des tables d'export et la détection des contenus d'essai et médias référencés.
 */
final class ProductionExportUnitTest extends TestCase
{
    private string $tempMediaDir = '';

    protected function setUp(): void
    {
        $this->tempMediaDir = sys_get_temp_dir() . '/pv-export-unit-' . bin2hex(random_bytes(5));
        mkdir($this->tempMediaDir . '/2027/01', 0777, true);
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->tempMediaDir);
    }

    public function testPolicyCoversAllThirtyTwoKnownTables(): void
    {
        $policy = new ProductionTablePolicy();
        $tables = $policy->orderedTables();

        self::assertCount(32, $tables);
        self::assertTrue($policy->isKnown('schema_migration'));
        self::assertTrue($policy->isKnown('article_revision'));
        self::assertFalse($policy->isKnown('unknown_custom_table'));
        self::assertNull($policy->rule('unknown_custom_table'));

        $accountRule = $policy->rule('account');
        self::assertNotNull($accountRule);
        self::assertFalse($accountRule['keep']);

        $revisionRule = $policy->rule('article_revision');
        self::assertNotNull($revisionRule);
        self::assertTrue($revisionRule['keep']);
        self::assertSame(['author_account_id'], $revisionRule['nullify']);
    }

    public function testInspectorDetectsTrialContentsAndCollectsOnlyReferencedMediaWithVariants(): void
    {
        file_put_contents($this->tempMediaDir . '/2027/01/hero.webp', 'img');
        file_put_contents($this->tempMediaDir . '/2027/01/hero-480.webp', 'img');
        file_put_contents($this->tempMediaDir . '/2027/01/hero-800.webp', 'img');
        file_put_contents($this->tempMediaDir . '/2027/01/orphan.webp', 'img');
        file_put_contents($this->tempMediaDir . '/2027/01/orphan-800.webp', 'img');

        $inspector = new ProductionContentInspector($this->tempMediaDir);
        $report = $inspector->inspect([
            'article' => [
                ['id' => 1, 'slug' => 'mon-article-brouillon', 'status' => 'draft'],
            ],
            'article_translation' => [
                ['article_id' => 1, 'locale' => 'fr', 'title' => 'Titre de test', 'seo_title' => null, 'body_json' => '[{"text":"http://localhost:8000/page"}]'],
            ],
            'project' => [
                ['id' => 2, 'slug' => 'projet-pilote', 'status' => 'draft'],
            ],
            'job_offer' => [
                ['id' => 3, 'slug' => 'offre-interne', 'status' => 'draft'],
            ],
            'custom_page' => [
                ['id' => 4, 'slug' => 'page-cachee', 'status' => 'draft'],
            ],
            'team_member' => [
                ['id' => 5, 'slug' => 'membre-masque', 'full_name' => 'Camille Martin', 'is_visible' => 0, 'linkedin_url' => null],
            ],
            'client_logo' => [
                ['id' => 6, 'name' => 'Logo Masqué', 'is_visible' => 0, 'website_url' => 'https://client.test'],
            ],
            'setting' => [
                ['setting_key' => 'contact.phone', 'value' => '"01 23 45 67 89"'],
                ['setting_key' => 'contact.email', 'value' => '"contact@agencelocale.test"'],
                ['setting_key' => 'contact.street', 'value' => '"Rue provisoire"'],
                ['setting_key' => 'chatbot.enabled', 'value' => 'true'],
            ],
            'media' => [
                ['id' => 10, 'path' => '2027/01/hero.webp'],
                ['id' => 11, 'path' => '2027/01/absent.webp'],
            ],
        ]);

        self::assertSame(['2027/01/hero-480.webp', '2027/01/hero-800.webp', '2027/01/hero.webp'], $report['media_files']);
        self::assertSame(['2027/01/absent.webp'], $report['missing_media']);

        $joined = implode("\n", $report['warnings']);
        self::assertStringContainsString('Article non publié (draft) : mon-article-brouillon', $joined);
        self::assertStringContainsString('Réalisation non publiée (draft) : projet-pilote', $joined);
        self::assertStringContainsString('Offre d’emploi en brouillon (draft) : offre-interne', $joined);
        self::assertStringContainsString('Page ajoutée non publiée (draft) : page-cachee', $joined);
        self::assertStringContainsString('Membre d’équipe masqué : membre-masque', $joined);
        self::assertStringContainsString('Logo client masqué : Logo Masqué', $joined);
        self::assertStringContainsString('Titre ou identifiant d’essai dans article_translation.title', $joined);
        self::assertStringContainsString('Adresse locale ou d’essai dans article_translation.body_json', $joined);
        self::assertStringContainsString('Adresse locale ou d’essai dans client_logo.website_url', $joined);
        self::assertStringContainsString('contact.phone', $joined);
        self::assertStringContainsString('contact.email', $joined);
        self::assertStringContainsString('contact.street', $joined);
        self::assertStringContainsString('chatbot.enabled actif', $joined);
        self::assertStringContainsString('2027/01/absent.webp', $joined);
    }

    private function removeDirectory(string $dir): void
    {
        if ($dir === '' || !is_dir($dir)) {
            return;
        }
        foreach (scandir($dir) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $full = $dir . DIRECTORY_SEPARATOR . $entry;
            is_dir($full) ? $this->removeDirectory($full) : @unlink($full);
        }
        @rmdir($dir);
    }
}
