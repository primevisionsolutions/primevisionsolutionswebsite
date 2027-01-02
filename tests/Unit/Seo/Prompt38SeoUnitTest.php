<?php

declare(strict_types=1);

namespace App\Tests\Unit\Seo;

use App\Core\Config\Config;
use App\Core\Container;
use App\Core\CoreServices;
use App\Seo\StructuredData\OrganizationSchema;
use App\Seo\StructuredData\PostalAddressSchema;
use App\Seo\StructuredData\ServiceSchema;
use App\Seo\StructuredData\WebSiteSchema;
use PHPUnit\Framework\TestCase;

/**
 * Vérifie les schémas JSON-LD enrichis (lot 4) et l'avertissement APP_URL en production (lot 7).
 */
final class Prompt38SeoUnitTest extends TestCase
{
    public function testOrganizationSchemaIncludesRequiredIdentityFields(): void
    {
        $schema = (new OrganizationSchema(
            homeUrl: 'https://primevisionsolutions.fr/',
            phone: '01 88 31 89 12',
            email: 'contact@primevisionsolutions.fr',
            socialUrls: ['https://linkedin.com/company/prime-vision-solutions-france'],
            address: new PostalAddressSchema('25 rue de Ponthieu', '75008 Paris'),
            logoUrl: 'https://primevisionsolutions.fr/assets/images/logo/logo-couleur.png',
            imageUrl: 'https://primevisionsolutions.fr/assets/images/partage/og-defaut.png',
        ))->toArray();

        self::assertSame(['Organization', 'ProfessionalService'], $schema['@type']);
        self::assertSame('https://primevisionsolutions.fr/#organization', $schema['@id']);
        self::assertSame('PRIME VISION SOLUTIONS', $schema['legalName']);
        self::assertSame('ImageObject', $schema['logo']['@type'] ?? null);
        self::assertSame('France', $schema['areaServed']['name'] ?? null);
        self::assertSame('https://primevisionsolutions.fr/assets/images/partage/og-defaut.png', $schema['image']);
    }

    public function testWebSiteAndServiceSchemasLinkToOrganizationId(): void
    {
        $orgId = 'https://primevisionsolutions.fr/#organization';
        $site = (new WebSiteSchema('https://primevisionsolutions.fr/', 'fr'))->toArray();
        self::assertSame('WebSite', $site['@type']);
        self::assertSame($orgId, $site['publisher']['@id'] ?? null);

        $service = (new ServiceSchema('https://primevisionsolutions.fr/creation-site-web', 'Site', 'Desc', [], $orgId))->toArray();
        self::assertSame(['@id' => $orgId], $service['provider']);
    }

    public function testCoreServicesLogsWarningForInsecureProductionUrl(): void
    {
        $tmpDir = sys_get_temp_dir() . '/pvs-log-test-' . bin2hex(random_bytes(4));
        mkdir($tmpDir . '/var/log', 0775, true);
        try {
            $config = new Config([
                'env' => 'production',
                'url' => 'http://localhost',
                'secret' => str_repeat('a', 32),
                'db' => ['name' => 'db_test', 'user' => 'root'],
                'paths' => ['logs' => 'var/log', 'cache' => 'var/cache', 'sessions' => 'var/sessions'],
            ]);
            $services = new CoreServices($tmpDir, $config, static fn (): array => []);
            $services->register(new Container());

            $logs = glob($tmpDir . '/var/log/app-*.log') ?: [];
            self::assertNotEmpty($logs);
            $content = (string) file_get_contents($logs[0]);
            self::assertStringContainsString('WARNING', $content);
            self::assertStringContainsString('APP_URL', $content);
        } finally {
            array_map('unlink', glob($tmpDir . '/var/log/*') ?: []);
            @rmdir($tmpDir . '/var/log');
            @rmdir($tmpDir . '/var');
            @rmdir($tmpDir);
        }
    }
}
