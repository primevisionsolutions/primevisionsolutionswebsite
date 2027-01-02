<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared;

use App\Core\Http\Request;
use App\Core\Http\SafeHttpClient;
use App\Core\Log\Logger;
use App\Core\View\ViewFactory;
use App\Shared\Enum\PublicationStatus;
use App\Shared\Export\CsvExporter;
use App\Shared\Http\RequestInput;
use App\Shared\Pdf\PdfRenderer;
use App\Shared\Security\ClientKey;
use App\Shared\Security\Honeypot;
use App\Shared\Security\PublicAddressGuard;
use App\Shared\Security\SecretCipher;
use App\Shared\Security\TurnstileVerifier;
use App\Shared\Security\UnsafeAddressException;
use App\Shared\Text\AdminTranslations;
use App\Shared\Text\ParisDate;
use App\Shared\Text\PlainText;
use App\Tests\Support\Fakes;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use RuntimeException;
use Throwable;

/**
 * Éprouve les refus et les cas limites des outils communs : dates, adresses, chiffrement, anti-robots.
 */
final class SharedEdgesTest extends TestCase
{
    private string $dir = '';

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/pv-shared-' . bin2hex(random_bytes(5));
        mkdir($this->dir);
    }

    protected function tearDown(): void
    {
        Fakes::reset();
        foreach (glob($this->dir . '/*/*') ?: [] as $file) {
            unlink($file);
        }
        foreach (glob($this->dir . '/*') ?: [] as $path) {
            is_dir($path) ? rmdir($path) : unlink($path);
        }
        rmdir($this->dir);
    }

    private function fails(callable $call): string
    {
        try {
            $call();
        } catch (Throwable $exception) {
            return $exception->getMessage();
        }
        self::fail('Un refus était attendu.');
    }

    public function testDates(): void
    {
        $dates = new ParisDate();
        $paris = new DateTimeImmutable('now', new DateTimeZone('Europe/Paris'));
        $utc = static fn (DateTimeImmutable $date): string => $date->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');

        self::assertSame('', $dates->toNumeric(null, 'Aujourd’hui', ''));
        self::assertSame('abc', $dates->toNumeric('abc', 'Aujourd’hui', ''));
        self::assertSame('abc', $dates->toShort('abc', 'Aujourd’hui', 'Hier'));
        self::assertSame('abc', $dates->toLong('abc'));
        self::assertSame('Hier', $dates->toShort($utc($paris->modify('-1 day')), 'Aujourd’hui', 'Hier'));
        self::assertStringContainsString('2001', $dates->toShort('2001-03-05 12:00:00', 'Aujourd’hui', 'Hier'));
        self::assertStringContainsString('2001', $dates->toLong('2001-03-05 12:00:00'));
        $dates->toShort($utc($paris->modify('first day of january')->modify('+1 day')), 'Aujourd’hui', 'Hier');
        self::assertNull($dates->parisInputToUtc('2027-02-30T10:00'));
        self::assertNull($dates->parisInputToUtc('2027-02-01T25:00'));
        self::assertNull($dates->parisInputToUtc('demain'));

        self::assertFalse(PublicationStatus::Published->isOnline('n’importe quoi'));
        self::assertSame('published', PublicationStatus::Published->displayState(null));
        self::assertSame('info', PublicationStatus::Published->badgeTone('2999-01-01 00:00:00'));
    }

    public function testAddresses(): void
    {
        $guard = new PublicAddressGuard();
        Fakes::set('App\\Shared\\Security\\gethostbynamel', static fn (): array => ['10.0.0.1']);
        $this->expectedRefusal(fn () => $guard->resolvePublicIp('interne.example.org'));
        Fakes::set('App\\Shared\\Security\\gethostbynamel', static fn (): bool => false);
        Fakes::set('App\\Shared\\Security\\dns_get_record', static fn (): array => [['ipv6' => 'fe80::1']]);
        $this->expectedRefusal(fn () => $guard->resolvePublicIp('six.example.org'));
        self::assertFalse($guard->isPublicIp('pas une adresse'));
        Fakes::set('App\\Shared\\Security\\dns_get_record', static fn (): array => []);
        $this->expectedRefusal(fn () => $guard->resolvePublicIp('absent.example.org'));

        // La seconde barrière, au cas où le filtre de PHP laisserait passer une plage réservée.
        $v4 = new ReflectionMethod(PublicAddressGuard::class, 'isPublicIpv4');
        $v6 = new ReflectionMethod(PublicAddressGuard::class, 'isPublicIpv6');
        foreach (['0.1.2.3', '127.0.0.1', '100.64.0.1', '192.0.0.1', '192.88.99.1', '198.18.0.1', '198.51.100.1', '203.0.113.1', '224.0.0.1'] as $address) {
            self::assertFalse($v4->invoke($guard, (string) inet_pton($address)), $address);
        }
        foreach (['fc00::1', 'fe80::1', '::ffff:10.0.0.1', '64:ff9b::1', 'ff02::1', '2002::1', '2001::1', '2001:db8::1', '100::1'] as $address) {
            self::assertFalse($v6->invoke($guard, (string) inet_pton($address)), $address);
        }
    }

    private function expectedRefusal(callable $call): void
    {
        try {
            $call();
            self::fail('Une adresse privée devait être refusée.');
        } catch (UnsafeAddressException $exception) {
            self::assertNotSame('', $exception->getMessage());
        }
    }

    public function testSecretsAndKeys(): void
    {
        self::assertSame(64, strlen((new ClientKey('cle', 'local'))->fromAccount(' A@EXAMPLE.invalid ')));
        $cipher = new SecretCipher(str_repeat('ab', 32), 'CLE');
        self::assertSame('secret', $cipher->decrypt($cipher->encrypt('secret')));
        $this->fails(fn () => $cipher->decrypt('abc'));
        $this->fails(fn () => (new SecretCipher('court', 'CLE'))->encrypt('x'));

        $log = (string) ini_get('error_log');
        ini_set('error_log', $this->dir . '/erreurs.log');
        try {
            self::assertStringContainsString('APP_SECRET', $this->fails(fn () => new ClientKey('', 'production')));
        } finally {
            ini_set('error_log', $log);
        }
    }

    public function testHumanVerification(): void
    {
        $verifier = new TurnstileVerifier('secrete', 'production', new SafeHttpClient(), new Logger($this->dir . '/log'));
        $form = new Request('POST', '/', [], ['cf-turnstile-response' => ' jeton '], [], [], [], '', '203.0.113.7', true);
        $json = new Request('POST', '/', [], [], [], ['content-type' => 'application/json'], [], '{"cf-turnstile-response":"jeton","website":"robot"}', '', true);

        Fakes::set('App\\Core\\Http\\curl_errno', static fn (): int => 0);
        Fakes::set('App\\Core\\Http\\curl_getinfo', static fn (): int => 200);
        Fakes::set('App\\Core\\Http\\curl_exec', static fn (): string => '{"success":true}');
        self::assertTrue($verifier->verify($form));
        self::assertTrue($verifier->verify($json));
        Fakes::set('App\\Core\\Http\\curl_getinfo', static fn (): int => 500);
        self::assertFalse($verifier->verify($form));
        Fakes::set('App\\Core\\Http\\curl_exec', static fn () => throw new RuntimeException('panne'));
        self::assertFalse($verifier->verify($form));

        self::assertTrue((new Honeypot())->isTriggered($json));
    }

    public function testSmallTools(): void
    {
        self::assertSame('', PlainText::fromJson('pas du json'));

        file_put_contents($this->dir . '/textes.php', "<?php\nreturn ['admin.leads.service.web' => 'Site web'];");
        self::assertSame(['web'], (new AdminTranslations($this->dir . '/textes.php'))->matchServiceCodes('site'));

        self::assertSame('?page=2', (new RequestInput())->buildFilterQuery('', '', '2'));

        Fakes::set('App\\Shared\\Export\\fopen', static fn (): bool => false);
        self::assertSame(500, (new CsvExporter())->toResponse('a.csv', ['a'], [])->statusCode());

        // Le dossier des polices est créé avant même de lire le gabarit.
        $views = (new \ReflectionClass(ViewFactory::class))->newInstanceWithoutConstructor();
        $this->fails(fn () => (new PdfRenderer($views, $this->dir, $this->dir . '/polices'))->render('pdf/absent', []));
        self::assertDirectoryExists($this->dir . '/polices');
    }
}
