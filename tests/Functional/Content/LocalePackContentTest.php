<?php

declare(strict_types=1);

namespace App\Tests\Functional\Content;

use App\Content\Repository\ContentValueRepository;
use App\Content\Schema\LocalePackLoader;
use App\Content\Schema\SchemaLoader;
use App\Content\Service\ContentReader;
use App\Content\Service\ContentWriter;
use App\Content\Service\TokenReplacer;
use App\Core\Log\Logger;
use App\Core\Security\HtmlSanitizer;
use App\Localization\Contract\LocaleProviderInterface;
use App\Localization\Repository\LocaleRepository;
use App\Tests\Functional\AdminFunctionalTestCase;

final class LocalePackContentTest extends AdminFunctionalTestCase
{
    private string $tempDir = '';

    protected function setUp(): void
    {
        $this->setUpAdmin();
        $this->tempDir = sys_get_temp_dir() . '/pv-content-pack-' . bin2hex(random_bytes(5));
        mkdir($this->tempDir . '/en', 0777, true);
        file_put_contents(
            $this->tempDir . '/en/commun.php',
            "<?php\nreturn ['cookies' => ['bouton' => 'Got it']];\n",
        );
        $this->container->get(LocaleRepository::class)->upsert('en', 'English', false, true, false, 2);
        $this->db->execute("DELETE FROM content_value WHERE content_key = 'commun.cookies.bouton'");
    }

    protected function tearDown(): void
    {
        $this->db->execute("DELETE FROM content_value WHERE content_key = 'commun.cookies.bouton'");
        @unlink($this->tempDir . '/en/commun.php');
        @rmdir($this->tempDir . '/en');
        @rmdir($this->tempDir);
        $this->tearDownAdmin();
    }

    public function testReaderFallbackAndWriterBaselineWithLocalePack(): void
    {
        $loader = new LocalePackLoader($this->tempDir);
        $reader = new ContentReader(
            schemas: $this->container->get(SchemaLoader::class),
            repository: $this->container->get(ContentValueRepository::class),
            locales: $this->container->get(LocaleProviderInterface::class),
            tokens: $this->container->get(TokenReplacer::class),
            sanitizer: $this->container->get(HtmlSanitizer::class),
            logger: $this->container->get(Logger::class),
            env: 'test',
            localePacks: $loader,
        );
        $writer = new ContentWriter(
            database: $this->db,
            schemas: $this->container->get(SchemaLoader::class),
            repository: $this->container->get(ContentValueRepository::class),
            locales: $this->container->get(LocaleProviderInterface::class),
            validator: $this->container->get(\App\Content\Service\ContentValueValidator::class),
            activity: $this->container->get(\App\Activity\Contract\ActivityLoggerInterface::class),
            currentAccount: $this->container->get(\App\Account\Contract\CurrentAccountInterface::class),
            localePacks: $loader,
        );

        // 1. Pack EN utilisé quand aucune surcharge DB n'existe.
        self::assertSame('Got it', $reader->text('commun.cookies.bouton', 'en'));

        // 2. Enregistrer la valeur livrée EN n'écrit rien en base.
        $writer->save('commun.cookies.bouton', 'en', 'Got it');
        $stored = $this->db->fetchOne("SELECT value FROM content_value WHERE content_key = 'commun.cookies.bouton' AND locale = 'en'");
        self::assertNull($stored);

        // 3. Une surcharge EN est bien enregistrée et prioritaire.
        $writer->save('commun.cookies.bouton', 'en', 'Understood');
        $stored = $this->db->fetchOne("SELECT value FROM content_value WHERE content_key = 'commun.cookies.bouton' AND locale = 'en'");
        self::assertNotNull($stored);

        // 4. Revenir à la valeur livrée supprime la surcharge EN.
        $writer->save('commun.cookies.bouton', 'en', 'Got it');
        $stored = $this->db->fetchOne("SELECT value FROM content_value WHERE content_key = 'commun.cookies.bouton' AND locale = 'en'");
        self::assertNull($stored);
    }
}
