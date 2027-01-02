<?php

declare(strict_types=1);

namespace App\Tests\Unit\Core;

use App\Core\Cache\FileCache;
use App\Core\Config\Config;
use App\Core\Config\EnvLoader;
use App\Core\Http\Cookie;
use App\Core\Http\FileResponse;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Http\SafeHttpClient;
use App\Core\Log\Logger;
use App\Core\Mail\Mail;
use App\Core\Mail\SmtpMailer;
use App\Core\Validation\Validator;
use App\Tests\Support\Fakes;
use PHPMailer\PHPMailer\Exception as MailerException;
use PHPMailer\PHPMailer\PHPMailer;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class HttpAndMailTest extends TestCase
{
    private string $dir = '';

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/pv-core-' . bin2hex(random_bytes(5));
        mkdir($this->dir);
    }

    protected function tearDown(): void
    {
        Fakes::reset();
        foreach (array_merge(glob($this->dir . '/*/*') ?: [], glob($this->dir . '/{,.}[!.]*', GLOB_BRACE) ?: []) as $path) {
            is_dir($path) ? @rmdir($path) : @unlink($path);
        }
        @rmdir($this->dir);
    }

    public function testRequestBuiltFromGlobals(): void
    {
        $saved = [$_SERVER, $_GET, $_POST, $_COOKIE, $_FILES];
        $_SERVER['REQUEST_URI'] = '/page?x=1';
        $_SERVER['REQUEST_METHOD'] = 'post';
        $_SERVER['HTTPS'] = 'on';
        $_SERVER['HTTP_X_TEST'] = 'oui';
        $_SERVER['CONTENT_TYPE'] = 'application/json';
        $_SERVER['HTTP_NOMBRE'] = 5;
        $_SERVER['REMOTE_ADDR'] = ' 10.0.0.1 ';
        $_GET = ['x' => '1'];
        $_POST = ['y' => '2'];
        $_COOKIE = ['a' => 'b', 'c' => ['tableau']];
        $_FILES = [
            'cv' => ['name' => 'cv.pdf', 'tmp_name' => '/tmp/x', 'type' => 'application/pdf', 'size' => 4, 'error' => 0],
            'multiple' => ['name' => ['a', 'b']],
        ];
        try {
            $request = Request::fromGlobals();
            unset($_SERVER['HTTPS']);
            $_SERVER['SERVER_PORT'] = '443';
            self::assertTrue(Request::fromGlobals()->isHttps());
        } finally {
            [$_SERVER, $_GET, $_POST, $_COOKIE, $_FILES] = $saved;
        }

        self::assertSame('POST', $request->method());
        self::assertSame('/page', $request->path());
        self::assertTrue($request->isHttps());
        self::assertSame('oui', $request->header('X-Test'));
        self::assertSame(['y' => '2'], $request->allPost());
        self::assertSame('b', $request->cookie('a'));
        self::assertNull($request->cookie('c'));
        self::assertSame('10.0.0.1', $request->ip());
        self::assertSame('cv.pdf', $request->file('cv')?->originalName);
        self::assertNull($request->file('multiple'));
        self::assertTrue($request->isJson());
    }

    public function testResponsesAndCookies(): void
    {
        $cookie = new Cookie('n', 'a b', time() + 60, '/', 'exemple.fr');
        $value = $cookie->toHeaderValue();
        foreach (['n=a%20b', 'Expires=', 'Max-Age=', 'Domain=exemple.fr', 'Secure', 'HttpOnly', 'SameSite=Lax'] as $part) {
            self::assertStringContainsString($part, $value);
        }
        self::assertSame('n=v; Path=/', (new Cookie('n', 'v', secure: false, httpOnly: false, sameSite: ''))->toHeaderValue());

        $response = Response::html('<p>ok</p>')->withCookie($cookie);
        self::assertSame([$cookie], $response->cookies());
        ob_start();
        $response->send();
        self::assertSame('<p>ok</p>', ob_get_clean());

        file_put_contents($this->dir . '/f.txt', 'contenu');
        $file = new FileResponse($this->dir . '/f.txt', "a\"/b.txt", 'text/plain', true);
        self::assertSame('inline; filename="a__b.txt"', $file->headers()['Content-Disposition']);
        ob_start();
        $file->withCookie($cookie)->send();
        self::assertSame('contenu', ob_get_clean());

        $this->expectException(RuntimeException::class);
        new FileResponse($this->dir . '/absent', 'x');
    }

    /**
     * Les en-têtes ne peuvent partir que dans un processus qui n'a encore rien écrit.
     */
    #[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
    public function testResponsesSendTheirHeaders(): void
    {
        file_put_contents($this->dir . '/f.txt', 'c');
        ob_start();
        Response::text('x', 201)->withCookie(new Cookie('a', 'b'))->send();
        (new FileResponse($this->dir . '/f.txt', 'f.txt'))->withCookie(new Cookie('a', 'b'))->send();
        self::assertSame('xc', ob_get_clean());
    }

    public function testFileCache(): void
    {
        $cache = new FileCache($this->dir . '/cache');
        self::assertNull($cache->get('k'));
        $cache->set('k', ['a' => 1], 60);
        self::assertSame(['a' => 1], $cache->get('k'));
        $file = (glob($this->dir . '/cache/*.json') ?: [''])[0];
        foreach (['', 'pas du json', '{"value":1}'] as $broken) {
            file_put_contents($file, $broken);
            self::assertNull($cache->get('k'));
        }
        file_put_contents($file, '{"expires_at":1,"value":1}');
        self::assertNull($cache->get('k'));
        $cache->set('k', 1, 60);
        $cache->delete('k');
        self::assertNull($cache->get('k'));
        $cache->delete('k');
    }

    public function testConfigAccessors(): void
    {
        $config = new Config(['s' => 'a', 'i' => '5', 'b' => 'true', 'vrai' => false, 'bad' => 'xx', 'a' => [1]]);
        self::assertSame('a', $config->string('s'));
        self::assertSame('d', $config->string('z', 'd'));
        self::assertSame(5, $config->int('i'));
        self::assertSame(7, $config->int('z', 7));
        self::assertTrue($config->bool('b'));
        self::assertFalse($config->bool('vrai'));
        self::assertTrue($config->bool('z', true));
        self::assertSame([1], $config->array('a'));
        self::assertSame([], $config->array('s'));

        $log = ini_set('error_log', $this->dir . '/php.log');
        foreach ([
            fn () => $config->string('z', required: true),
            fn () => $config->int('z', required: true),
            fn () => $config->bool('z', required: true),
            fn () => $config->int('bad'),
            fn () => $config->bool('bad'),
        ] as $call) {
            try {
                $call();
                self::fail('Une erreur était attendue.');
            } catch (RuntimeException $exception) {
                self::assertStringContainsString('configuration', $exception->getMessage());
            }
        }
        ini_set('error_log', (string) $log);
    }

    public function testEnvFileParsing(): void
    {
        file_put_contents($this->dir . '/.env', "# note\n\nSANS_SEPARATEUR\n 1MAUVAIS=x\nPV_T_A='b'\nPV_T_B=\"c\"\n");
        $values = (new EnvLoader())->load($this->dir);
        self::assertSame('b', $values['PV_T_A']);
        self::assertArrayNotHasKey('1MAUVAIS', $values);
        unset($_SERVER['PV_T_A'], $_SERVER['PV_T_B'], $_ENV['PV_T_A'], $_ENV['PV_T_B']);

        Fakes::set('App\\Core\\Config\\file', static fn (): bool => false);
        self::assertSame([], (new EnvLoader())->load($this->dir));
    }

    public function testValidator(): void
    {
        $v = new Validator();
        self::assertTrue($v->required(0));
        self::assertFalse($v->required('  '));
        self::assertFalse($v->required([]));
        self::assertFalse($v->email(''));
        self::assertTrue($v->phone('06 12 34 56 78'));
        self::assertFalse($v->phone(''));
        self::assertTrue($v->url('https://a.fr'));
        self::assertFalse($v->url(''));
        self::assertFalse($v->url('pas une adresse'));
        self::assertFalse($v->url('ftp://a.fr/x'));
        self::assertTrue($v->intRange('5', 1, 9));
        self::assertFalse($v->intRange('x', 1, 9));
    }

    public function testLoggerWritesAndPrunesOldFiles(): void
    {
        $logger = new Logger($this->dir . '/log');
        $logger->info('i');
        $logger->warning('w', ['a' => 1]);
        $old = $this->dir . '/log/app-2000-01-01.log';
        file_put_contents($old, 'x');
        touch($old, time() - 30 * 86400);
        // Le ménage a lieu une fois sur cent environ.
        for ($i = 0; $i < 3000 && is_file($old); $i++) {
            $logger->error('e');
            clearstatcache();
        }
        self::assertFileDoesNotExist($old);
    }

    public function testHttpClientRequests(): void
    {
        $options = [];
        Fakes::set('App\\Core\\Http\\curl_setopt_array', static function (\CurlHandle $handle, array $set) use (&$options): bool {
            $options = $set;

            return true;
        });
        Fakes::set('App\\Core\\Http\\curl_getinfo', static fn (): int => 201);
        Fakes::set('App\\Core\\Http\\curl_exec', static function () use (&$options): string {
            $read = $options[CURLOPT_HEADERFUNCTION] ?? null;
            if ($read !== null) {
                $read(curl_init(), 'Retry-After: 12');
            }

            return 'corps';
        });
        $client = new SafeHttpClient();

        self::assertSame(['status' => 201, 'body' => 'corps'], $client->postForm('https://exemple.fr', ['a' => 1], ['X-A' => 'b']));
        $json = $client->postJson('https://exemple.fr:8443/x', ['a' => 1], ['X-A' => 'b'], 5, '2001:db8::1');
        self::assertSame(12, $json['retryAfter']);
        self::assertSame(['exemple.fr:8443:[2001:db8::1]'], $options[CURLOPT_RESOLVE]);

        foreach (['Retry-After: Wed, 21 Oct 2099 07:28:00 GMT', 'Retry-After: bientôt'] as $header) {
            Fakes::set('App\\Core\\Http\\curl_exec', static function () use (&$options, $header): string {
                $options[CURLOPT_HEADERFUNCTION](curl_init(), $header);

                return '';
            });
            $result = $client->postJson('https://exemple.fr', []);
            self::assertTrue($result['retryAfter'] === null || $result['retryAfter'] > 0);
        }
    }

    public function testHttpClientFailures(): void
    {
        $client = new SafeHttpClient();
        $message = static function (callable $call): string {
            try {
                $call();
            } catch (RuntimeException $exception) {
                return $exception->getMessage();
            }

            return '';
        };

        self::assertStringContainsString('HTTPS', $message(fn () => $client->postForm('http://a.fr', [])));
        Fakes::set('App\\Core\\Http\\curl_exec', static fn (): bool => false);
        Fakes::set('App\\Core\\Http\\curl_errno', static fn (): int => 28);
        self::assertStringContainsString('28', $message(fn () => $client->postForm('https://a.fr', [])));
        Fakes::set('App\\Core\\Http\\curl_init', static fn (): bool => false);
        self::assertStringContainsString('initialiser', $message(fn () => $client->postForm('https://a.fr', [])));
    }

    public function testSmtpMailer(): void
    {
        $logger = new Logger($this->dir . '/log');
        $mail = new Mail('a@b.fr', "Sujet\r\nBcc: x", '<p>h</p>', 't', replyTo: 'r@b.fr', replyToName: 'R', toName: 'Nom');
        $transport = new class (true) extends PHPMailer {
            public function send(): bool
            {
                return true;
            }
        };
        $mailer = fn (string $host, ?callable $factory = null): SmtpMailer => new SmtpMailer($host, 465, 'u', 'p', 'site@b.fr', 'Site', $logger, $factory);

        self::assertFalse($mailer('')->send($mail));
        self::assertTrue($mailer('smtp.exemple.fr', static fn (): PHPMailer => $transport)->send($mail));
        self::assertSame('SujetBcc: x', $transport->Subject);
        self::assertSame(PHPMailer::ENCRYPTION_SMTPS, $transport->SMTPSecure);

        $failing = new class (true) extends PHPMailer {
            public function send(): bool
            {
                throw new MailerException('refusé');
            }
        };
        self::assertFalse($mailer('smtp.exemple.fr', static fn (): PHPMailer => $failing)->send($mail));
        self::assertTrue((new SmtpMailer('h', 587, '', '', 'site@b.fr', 'Site', $logger, static fn (): PHPMailer => $transport))->send($mail));
        self::assertSame(PHPMailer::ENCRYPTION_STARTTLS, $transport->SMTPSecure);
        // Le transport par défaut refuse une adresse invalide avant toute connexion.
        self::assertFalse($mailer('smtp.exemple.fr')->send(new Mail('pas-une-adresse', 's', 'h', 't')));
    }
}
