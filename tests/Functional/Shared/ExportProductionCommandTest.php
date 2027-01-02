<?php

declare(strict_types=1);

namespace App\Tests\Functional\Shared;

use App\Core\Console\ConsoleOutput;
use App\Core\Database\Database;
use App\Core\Database\Migrator;
use App\Shared\Command\ExportProductionCommand;
use App\Tests\Functional\FunctionalTestCase;
use DOMDocument;

/**
 * Vérifie l'export de production, le vidage des tables sensibles et la réponse 200 sur tout le plan du site après réimport.
 */
final class ExportProductionCommandTest extends FunctionalTestCase
{
    private string $exportDir = '';

    protected function setUp(): void
    {
        $this->bootKernel();
        $this->exportDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'pv-prod-export-' . bin2hex(random_bytes(5));
    }

    protected function tearDown(): void
    {
        $this->db->execute('DROP TABLE IF EXISTS `_unexpected_extra_table`');
        $this->removeDirectory($this->exportDir);
    }

    public function testCommandRejectsMissingInvalidOrInsideRepositoryPaths(): void
    {
        /** @var ExportProductionCommand $command */
        $command = $this->container->get(ExportProductionCommand::class);
        $output = new ConsoleOutput();

        self::assertSame('app:export:production', $command->name());
        self::assertNotSame('', $command->description());
        self::assertSame(1, $command->run([], $output));
        self::assertSame(1, $command->run(['--unknown-flag'], $output));
        self::assertSame(1, $command->run(['--output-dir=' . dirname(__DIR__, 3) . '/var/export-interdit'], $output));

        $traversal = $this->exportDir . '/inexistant/../../' . basename(dirname(__DIR__, 3)) . '/var/interdit';
        if (strtolower(dirname($this->exportDir)) === strtolower(dirname(__DIR__, 4))) {
            self::assertSame(1, $command->run(['--output-dir=' . $traversal], $output));
        }
    }

    public function testUnknownTableStopsExportImmediately(): void
    {
        $this->db->execute('CREATE TABLE `_unexpected_extra_table` (id INT PRIMARY KEY) ENGINE=InnoDB');
        /** @var ExportProductionCommand $command */
        $command = $this->container->get(ExportProductionCommand::class);

        $exit = $command->run(['--output-dir=' . $this->exportDir], new ConsoleOutput());

        self::assertSame(1, $exit);
        self::assertFileDoesNotExist($this->exportDir . DIRECTORY_SEPARATOR . ExportProductionCommand::SQL_FILENAME);
    }

    public function testExportImportsIntoEmptyDatabaseAndAllSitemapUrlsRespond200(): void
    {
        foreach (['app:import:articles', 'app:import:job-offers', 'app:import:english-data'] as $cmd) {
            self::assertSame(0, $this->kernel->runConsole(['console', $cmd]));
        }

        $this->seedSensitiveAndAccountLinkedRows();

        /** @var ExportProductionCommand $command */
        $command = $this->container->get(ExportProductionCommand::class);
        $exit = $command->run(['--output-dir', $this->exportDir], new ConsoleOutput());
        self::assertSame(0, $exit);

        $sqlFile = $this->exportDir . DIRECTORY_SEPARATOR . ExportProductionCommand::SQL_FILENAME;
        $mediaFile = $this->exportDir . DIRECTORY_SEPARATOR . ExportProductionCommand::MEDIA_FILENAME;
        self::assertFileExists($sqlFile);
        self::assertFileExists($mediaFile);

        $sql = (string) file_get_contents($sqlFile);
        self::assertNotSame('', $sql);
        self::assertStringNotContainsString('sk-secret-cipher-local', $sql);
        self::assertStringNotContainsString('admin-local-secret@example.invalid', $sql);
        self::assertStringNotContainsString('prospect-local@example.invalid', $sql);

        $this->dropAllTables($this->db);
        $this->importSqlDump($this->db, $sql);

        $migrator = new Migrator($this->db, dirname(__DIR__, 3) . '/migrations');
        self::assertSame([], $migrator->migrate(), 'Aucune migration ne doit manquer après import.');

        $emptied = [
            'account', 'activity_log', 'rate_limit_hit', 'lead',
            'job_application', 'newsletter_subscriber', 'ai_provider',
            'chat_conversation', 'chat_message', 'chat_passage',
        ];
        foreach ($emptied as $table) {
            $row = $this->db->fetchOne('SELECT COUNT(*) AS n FROM `' . $table . '`');
            self::assertSame(0, (int) ($row['n'] ?? -1), sprintf('La table %s doit être vide.', $table));
        }

        $rev = $this->db->fetchOne('SELECT author_account_id FROM article_revision ORDER BY id DESC LIMIT 1');
        self::assertNotNull($rev);
        self::assertNull($rev['author_account_id']);

        $cv = $this->db->fetchOne('SELECT updated_by FROM content_value WHERE content_key = :k LIMIT 1', ['k' => 'accueil.ouverture.surtitre']);
        self::assertNotNull($cv);
        self::assertNull($cv['updated_by']);

        $this->bootKernel();
        $sitemapRes = $this->get('/sitemap.xml');
        self::assertSame(200, $sitemapRes->statusCode());

        $paths = $this->extractSitemapPaths($sitemapRes->content());
        self::assertGreaterThanOrEqual(25, count($paths));

        foreach ($paths as $path) {
            $fr = $this->get($path);
            self::assertSame(200, $fr->statusCode(), 'Échec FR sur ' . $path);
            $en = $this->get($path, ['lang' => 'en']);
            self::assertSame(200, $en->statusCode(), 'Échec EN sur ' . $path);
        }
    }

    private function seedSensitiveAndAccountLinkedRows(): void
    {
        $this->db->execute(
            "INSERT INTO account (email, display_name, password, role, totp_secret, is_active, created_at, updated_at)
             VALUES ('admin-local-secret@example.invalid', 'Admin Local', 'hash', 'admin', 'totp-cipher', 1, UTC_TIMESTAMP(), UTC_TIMESTAMP())",
        );
        $accountId = $this->db->lastInsertId();

        $article = $this->db->fetchOne('SELECT id FROM article ORDER BY id ASC LIMIT 1');
        self::assertNotNull($article);
        $articleId = (int) $article['id'];

        $this->db->execute(
            "INSERT INTO article_revision (article_id, locale, title, summary, body_json, author_account_id, created_at)
             VALUES (:aid, 'fr', 'Titre révisé', 'Résumé', '[]', :uid, UTC_TIMESTAMP())",
            ['aid' => $articleId, 'uid' => $accountId],
        );

        $this->db->execute(
            "INSERT INTO content_value (content_key, locale, value, updated_by, created_at, updated_at)
             VALUES ('accueil.ouverture.surtitre', 'fr', '\"Agence web à Paris\"', :uid, UTC_TIMESTAMP(), UTC_TIMESTAMP())
             ON DUPLICATE KEY UPDATE updated_by = VALUES(updated_by)",
            ['uid' => $accountId],
        );

        $this->db->execute(
            "INSERT INTO `lead` (reference, source, service_code, name, email, message, details, status, mail_sent, consent_at, locale, created_at, updated_at)
             VALUES ('DEV-20270102-CAFE', 'contact', 'web', 'Prospect Local', 'prospect-local@example.invalid', 'Essai local de formulaire', '{}', 'new', 1, UTC_TIMESTAMP(), 'fr', UTC_TIMESTAMP(), UTC_TIMESTAMP())",
        );

        $this->db->execute(
            "INSERT INTO ai_provider (name, base_url, model, api_key_cipher, api_key_hint, is_active, position, created_at, updated_at)
             VALUES ('Fournisseur Local', 'https://api.openai.com/v1', 'gpt-4o-mini', 'sk-secret-cipher-local', '1234', 1, 0, UTC_TIMESTAMP(), UTC_TIMESTAMP())",
        );
    }

    private function dropAllTables(Database $database): void
    {
        $rows = $database->fetchAll("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
        $database->execute('SET FOREIGN_KEY_CHECKS = 0');
        try {
            foreach ($rows as $row) {
                $table = (string) reset($row);
                $database->execute('DROP TABLE `' . $table . '`');
            }
        } finally {
            $database->execute('SET FOREIGN_KEY_CHECKS = 1');
        }
    }

    private function importSqlDump(Database $database, string $sql): void
    {
        $lines = explode("\n", $sql);
        $buffer = '';
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($buffer === '' && ($trimmed === '' || str_starts_with($trimmed, '--'))) {
                continue;
            }
            $buffer .= $line . "\n";
            if (str_ends_with(rtrim($line, "\r"), ';')) {
                $database->execute(trim($buffer));
                $buffer = '';
            }
        }
    }

    /**
     * @return list<string>
     */
    private function extractSitemapPaths(string $xml): array
    {
        $dom = new DOMDocument();
        self::assertTrue($dom->loadXML($xml));
        $paths = [];
        foreach ($dom->getElementsByTagName('loc') as $node) {
            $path = (string) parse_url(trim($node->textContent), PHP_URL_PATH);
            if ($path !== '') {
                $paths[$path] = true;
            }
        }

        return array_keys($paths);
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
