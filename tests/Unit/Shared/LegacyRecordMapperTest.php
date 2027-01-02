<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared;

use App\Shared\Legacy\LegacyConnectionConfig;
use App\Shared\Legacy\LegacyCvCopier;
use App\Shared\Legacy\LegacyLeadMapper;
use App\Shared\Legacy\LegacyRecordMapper;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

/**
 * Vérifie sur des données inventées le découpage, les correspondances de statuts, les empreintes et la copie des CV.
 */
final class LegacyRecordMapperTest extends TestCase
{
    private string $tempDir = '';

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'pv-legacy-unit-' . bin2hex(random_bytes(5));
        mkdir($this->tempDir . '/src-cv/data/careers/cv', 0777, true);
        mkdir($this->tempDir . '/dst-cv', 0777, true);
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->tempDir);
    }

    public function testConnectionConfigDefaultsToDryRunAndBlocksProductionSameDbOrInsideRepoCvDir(): void
    {
        $mainDb = ['host' => '127.0.0.1', 'port' => 3306, 'name' => 'pvs_new', 'user' => 'u', 'password' => 'p'];
        $repoRoot = dirname(__DIR__, 3);

        $cfg = LegacyConnectionConfig::fromArguments(
            ['--db-name=pvs_old', '--cv-dir=' . $this->tempDir . '/src-cv'],
            $mainDb,
            'production',
            $repoRoot,
        );
        self::assertFalse($cfg->execute);
        self::assertSame('pvs_old', $cfg->dbName);
        self::assertNotNull($cfg->cvDir);

        $execCfg = LegacyConnectionConfig::fromArguments(['--db-name', 'pvs_old', '--execute'], $mainDb, 'production', $repoRoot);
        self::assertTrue($execCfg->execute);

        $this->assertThrowsInvalidArgument(static fn () => LegacyConnectionConfig::fromArguments([], $mainDb, 'local', $repoRoot));
        $this->assertThrowsInvalidArgument(static fn () => LegacyConnectionConfig::fromArguments(['--db-name=pvs_new'], $mainDb, 'production', $repoRoot));
        $this->assertThrowsInvalidArgument(static fn () => LegacyConnectionConfig::fromArguments(['--db-name=pvs_old', '--cv-dir=' . $repoRoot . '/public'], $mainDb, 'local', $repoRoot));
        $this->assertThrowsInvalidArgument(static fn () => LegacyConnectionConfig::fromArguments(['--db-name=pvs_old', '--unknown=1'], $mainDb, 'local', $repoRoot));
    }

    public function testLeadMapperRecognizesAllSourcesExtractsDetailsAndDeduplicates(): void
    {
        $mapper = new LegacyRecordMapper();
        $refs = [];
        $ids = [];

        $cases = [
            ['id' => 1, 'subject' => 'Demande de devis : Sites web', 'message' => "Besoin d'un site.\n\n---\nSite actuel : https://exemple-invente.fr\nOffre qui m’intéresse : Professionnel", 'expected_source' => 'contact', 'prefix' => 'DEV-20261110-'],
            ['id' => 2, 'subject' => 'Estimation simulateur (EST-20261111-AB12) : Boutiques en ligne', 'message' => 'Résumé estimation', 'expected_source' => 'estimate', 'prefix' => 'EST-20261111-AB12'],
            ['id' => 3, 'subject' => 'Audit Web (AUD-20261112-CD34) — exemple.fr (78/100)', 'message' => 'Résumé audit', 'expected_source' => 'audit', 'prefix' => 'AUD-20261112-CD34'],
            ['id' => 4, 'subject' => 'Configurateur de Style (STY-20261113-EF56) — Minimaliste', 'message' => 'Config style', 'expected_source' => 'style_config', 'prefix' => 'STY-20261113-EF56'],
            ['id' => 5, 'subject' => 'Simulateur App Mobile (MOB-20261114-1234) — Cross-plateforme', 'message' => 'Config mobile', 'expected_source' => 'mobile_sim', 'prefix' => 'MOB-20261114-1234'],
            ['id' => 6, 'subject' => 'Démo Chatbot Métier (IA-20261115-5678) — Santé', 'message' => 'Config IA', 'expected_source' => 'demo_ia', 'prefix' => 'IA-20261115-5678'],
            ['id' => 7, 'subject' => 'Rendez-vous demandé : Sites web', 'message' => 'Demande de rendez-vous via l’assistant hybride', 'expected_source' => 'chatbot', 'prefix' => 'DEV-20261110-'],
        ];

        foreach ($cases as $c) {
            $res = $mapper->mapLead([
                'id' => $c['id'],
                'name' => 'Contact Fictif ' . $c['id'],
                'email' => 'contact' . $c['id'] . '@exemple-fictif.invalid',
                'subject' => $c['subject'],
                'message' => $c['message'],
                'service_code' => 'web',
                'status' => 'in_progress',
                'created_at' => '2026-11-10 09:00:00',
            ], $refs, $ids);

            self::assertTrue($res['ok']);
            self::assertSame($c['expected_source'], $res['data']['source']);
            self::assertStringStartsWith($c['prefix'], (string) $res['data']['reference']);
        }

        $firstRes = $mapper->mapLead(['id' => 1, 'name' => 'X', 'email' => 'x@exemple.invalid', 'message' => 'Texte'], $refs, $ids);
        self::assertFalse($firstRes['ok']);
        self::assertSame('déjà importée', $firstRes['reason']);
    }

    public function testApplicationStatusMappingAndSubscriberTokenHashAndConsentRules(): void
    {
        $now = strtotime('2027-01-02 12:00:00 UTC');
        self::assertNotFalse($now);
        $mapper = new LegacyRecordMapper(new LegacyLeadMapper(), $now);

        $statusPairs = [
            'new' => 'new',
            'shortlisted' => 'to_call',
            'interview' => 'interview',
            'offer' => 'accepted',
            'hired' => 'accepted',
            'rejected' => 'rejected',
            'spam' => 'rejected',
        ];
        $appRefs = [];
        $idx = 1;
        foreach ($statusPairs as $legacyStatus => $expectedStatus) {
            $res = $mapper->mapApplication([
                'id' => $idx,
                'reference' => sprintf('CAND-20261201-%04X', $idx),
                'offer_slug' => 'developpeur-senior-php-symfony',
                'offer_title' => 'Développeur PHP',
                'first_name' => 'Prénom',
                'last_name' => 'Nom',
                'email' => 'cand' . $idx . '@exemple.invalid',
                'phone' => '06 00 00 00 0' . $idx,
                'cv_stored_name' => 'cv-20261201-0123456789abcdef01234567.pdf',
                'cv_original_name' => 'cv.pdf',
                'status' => $legacyStatus,
                'created_at' => '2026-12-01 10:00:00',
            ], $appRefs, ['developpeur-senior-php-symfony' => 42]);

            self::assertTrue($res['ok']);
            self::assertSame($expectedStatus, $res['data']['status']);
            self::assertSame(42, $res['data']['offer_id']);
            $idx++;
        }

        $emails = [];
        $hashes = [];
        $rawToken = str_repeat('a1b2c3', 8);

        $okSub = $mapper->mapSubscriber([
            'email' => 'Abonne@Exemple.invalid',
            'token' => $rawToken,
            'status' => 'confirmed',
            'source' => 'site',
            'consent_at' => '2026-12-15 08:30:00',
            'confirmed_at' => '2026-12-15 08:35:00',
            'created_at' => '2026-12-15 08:30:00',
        ], $emails, $hashes);
        self::assertTrue($okSub['ok']);
        self::assertSame('abonne@exemple.invalid', $okSub['data']['email']);
        self::assertSame(hash('sha256', $rawToken), $okSub['data']['token_hash']);

        $noConsent = $mapper->mapSubscriber([
            'email' => 'sans-consentement@exemple.invalid',
            'token' => str_repeat('d4e5f6', 8),
            'status' => 'confirmed',
            'consent_at' => null,
            'confirmed_at' => null,
            'created_at' => '2026-12-15 08:30:00',
        ], $emails, $hashes);
        self::assertFalse($noConsent['ok']);
        self::assertSame('sans date de consentement', $noConsent['reason']);

        $expiredPending = $mapper->mapSubscriber([
            'email' => 'attente-expiree@exemple.invalid',
            'token' => str_repeat('112233', 8),
            'status' => 'pending',
            'consent_at' => '2026-12-01 08:30:00',
            'last_sent_at' => '2026-12-01 08:30:00',
            'created_at' => '2026-12-01 08:30:00',
        ], $emails, $hashes);
        self::assertFalse($expiredPending['ok']);
        self::assertSame('inscription en attente expirée (> 7 jours)', $expiredPending['reason']);
    }

    public function testCvCopierValidatesSignaturesSupportsSubdirAndRespectsDryRun(): void
    {
        $cvName = 'cv-20261210-abcdef0123456789abcdef01.pdf';
        $badName = 'cv-20261210-111111111111111111111111.pdf';
        file_put_contents($this->tempDir . '/src-cv/data/careers/cv/' . $cvName, "%PDF-1.4\nfictif");
        file_put_contents($this->tempDir . '/src-cv/data/careers/cv/' . $badName, 'NOT-A-PDF');

        $copier = new LegacyCvCopier($this->tempDir . '/dst-cv');

        self::assertSame('ready', $copier->process($this->tempDir . '/src-cv', $cvName, $cvName, false));
        self::assertFileDoesNotExist($this->tempDir . '/dst-cv/' . $cvName);

        self::assertSame('copied', $copier->process($this->tempDir . '/src-cv', $cvName, $cvName, true));
        self::assertFileExists($this->tempDir . '/dst-cv/' . $cvName);
        self::assertSame('already_present', $copier->process($this->tempDir . '/src-cv', $cvName, $cvName, true));

        self::assertSame('missing', $copier->process($this->tempDir . '/src-cv', $badName, $badName, true));
    }

    private function assertThrowsInvalidArgument(callable $fn): void
    {
        try {
            $fn();
        } catch (InvalidArgumentException) {
            $this->addToAssertionCount(1);

            return;
        }
        self::fail('InvalidArgumentException attendue.');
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
