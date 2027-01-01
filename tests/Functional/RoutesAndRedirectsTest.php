<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Vérifie les codes HTTP, balises canoniques et redirections 301 de toutes les adresses du site.
 */
final class RoutesAndRedirectsTest extends FunctionalTestCase
{
    protected function setUp(): void
    {
        $this->bootKernel(['APP_URL' => 'https://primevisionsolutions.fr']);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function staticPages(): iterable
    {
        $paths = [
            // Principales
            '/', '/services', '/tarifs', '/realisations', '/blog', '/carrieres', '/contact', '/about',
            // Services
            '/creation-site-web', '/creation-boutique-en-ligne', '/application-sur-mesure',
            '/developpement-application-mobile-ios-android', '/chatbot-ia-et-automatisation',
            '/analyse-ingenierie-donnees-data-science', '/design-ui-ux', '/maintenance-site-web',
            // Outils
            '/audit-gratuit', '/simulateur', '/simulateur-mobile', '/configurateur-style', '/demo-ia',
            // Légales
            '/mentions-legales', '/confidentialite',
        ];
        foreach ($paths as $path) {
            yield $path => [$path];
        }
    }

    #[DataProvider('staticPages')]
    public function testPublicPageReturns200WithCanonical(string $path): void
    {
        $response = $this->get($path, [], ['host' => 'primevisionsolutions.fr'], true);

        self::assertSame(200, $response->statusCode(), "Statut inattendu sur $path");
        self::assertStringContainsString('<link rel="canonical"', $response->content(), "Balise canonical absente sur $path");
        $expectedCanonical = 'https://primevisionsolutions.fr' . $path;
        self::assertStringContainsString($expectedCanonical, $response->content(), "URL canonique invalide sur $path");
    }

    public function testDetailPagesReturn200WithCanonical(): void
    {
        $article = $this->db->fetchOne("SELECT slug FROM article WHERE status = 'published' AND published_at <= UTC_TIMESTAMP() LIMIT 1");
        $project = $this->db->fetchOne("SELECT slug FROM project WHERE status = 'published' AND published_at <= UTC_TIMESTAMP() LIMIT 1");
        $offer = $this->db->fetchOne("SELECT slug FROM job_offer WHERE status = 'published' AND published_at <= UTC_TIMESTAMP() LIMIT 1");
        self::assertNotNull($article);
        self::assertNotNull($project);
        self::assertNotNull($offer);

        foreach (['/blog/' . $article['slug'], '/realisations/' . $project['slug'], '/carrieres/' . $offer['slug']] as $path) {
            $res = $this->get($path, [], ['host' => 'primevisionsolutions.fr'], true);
            self::assertSame(200, $res->statusCode(), "Statut inattendu sur $path");
            self::assertStringContainsString('<link rel="canonical"', $res->content(), "Canonical absent sur $path");
        }

        $customSlug = 'page-test-fonctionnel-' . bin2hex(random_bytes(4));
        $this->db->execute(
            "INSERT INTO custom_page (slug, status, published_at, is_indexable, ever_published, version, created_at, updated_at)
             VALUES (:slug, 'published', UTC_TIMESTAMP(), 1, 1, 1, UTC_TIMESTAMP(), UTC_TIMESTAMP())",
            ['slug' => $customSlug],
        );
        $pageId = $this->db->lastInsertId();
        $this->db->execute(
            "INSERT INTO custom_page_translation (custom_page_id, locale, title, summary, body_html, created_at, updated_at)
             VALUES (:id, 'fr', 'Page test', 'Résumé de test fonctionnel.', '<p>Contenu de test.</p>', UTC_TIMESTAMP(), UTC_TIMESTAMP())",
            ['id' => $pageId],
        );

        try {
            $res = $this->get('/' . $customSlug, [], ['host' => 'primevisionsolutions.fr'], true);
            self::assertSame(200, $res->statusCode());
            self::assertStringContainsString('<link rel="canonical"', $res->content());
        } finally {
            $this->db->execute('DELETE FROM custom_page WHERE id = :id', ['id' => $pageId]);
        }
    }

    public function testTechnicalEndpointsReturn200(): void
    {
        foreach (['/sitemap.xml', '/robots.txt', '/.well-known/security.txt'] as $path) {
            $res = $this->get($path, [], ['host' => 'primevisionsolutions.fr'], true);
            self::assertSame(200, $res->statusCode(), "Statut inattendu sur $path");
            self::assertNotSame('', trim($res->content()));
        }

        // Fichier statique servi directement par le serveur web depuis public/.
        $manifestPath = dirname(__DIR__, 2) . '/public/site.webmanifest';
        self::assertFileExists($manifestPath);
        $decoded = json_decode((string) file_get_contents($manifestPath), true);
        self::assertIsArray($decoded);
    }

    public function testPermanentRedirects301(): void
    {
        $cases = [
            ['/carriere', 'primevisionsolutions.fr', true, '/carrieres'],
            ['/index.php', 'primevisionsolutions.fr', true, '/'],
            ['/services/', 'primevisionsolutions.fr', true, '/services'],
            ['/services', 'primevisionsolutions.fr', false, 'https://primevisionsolutions.fr/services'],
            ['/services', 'www.primevisionsolutions.fr', true, 'https://primevisionsolutions.fr/services'],
        ];

        foreach ($cases as [$path, $host, $isHttps, $expectedLocation]) {
            $res = $this->get($path, [], ['host' => $host], $isHttps);
            self::assertSame(301, $res->statusCode(), "301 attendu pour $path (host=$host, https=" . (int) $isHttps . ')');
            self::assertSame($expectedLocation, $res->headers()['Location'] ?? null, "Location inattendue pour $path");
        }
    }
}
