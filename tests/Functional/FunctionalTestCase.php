<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Core\Container;
use App\Core\Database\Database;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Kernel;
use App\Core\Mail\Mail;
use App\Core\Mail\MailerInterface;
use App\Core\Security\CsrfTokens;
use App\Core\Session\Session;
use PHPUnit\Framework\TestCase;
use App\Core\Security\RateLimiter;
use App\Shared\Security\ClientKey;
use ReflectionProperty;

/**
 * Socle partagé pour les tests fonctionnels in-process (Kernel, faux mailer, CSRF et seeds).
 */
abstract class FunctionalTestCase extends TestCase
{
    private static bool $seeded = false;

    /** @var list<Mail> */
    protected array $sentMails = [];

    protected Kernel $kernel;

    protected Container $container;

    protected Database $db;

    /**
     * @param array<string, string> $serverOverrides
     */
    protected function bootKernel(array $serverOverrides = [], bool $mailShouldFail = false): void
    {
        $dbName = (string) ($_SERVER['DB_NAME'] ?? getenv('DB_NAME'));
        self::assertStringEndsWith('_test', $dbName, 'La base de test doit se terminer par _test.');

        $env = array_merge([
            'APP_ENV' => 'local',
            'APP_URL' => 'http://localhost',
            'TURNSTILE_SITE_KEY' => '',
            'TURNSTILE_SECRET' => '',
            'SMTP_HOST' => '127.0.0.1',
            'SMTP_PORT' => '1025',
            'MAILER_FROM' => 'test@example.invalid',
            'DB_NAME' => $dbName,
        ], $serverOverrides);

        foreach ($env as $key => $value) {
            $_SERVER[$key] = $value;
            $_ENV[$key] = $value;
            putenv($key . '=' . $value);
        }

        $this->sentMails = [];
        $this->kernel = new Kernel(dirname(__DIR__, 2));
        $prop = new ReflectionProperty($this->kernel, 'container');
        /** @var Container $container */
        $container = $prop->getValue($this->kernel);
        $this->container = $container;
        $this->db = $this->container->get(Database::class);

        $this->seedOnce();
        $this->installFakeMailer($mailShouldFail);
        $this->resetSession();
    }

    protected function installFakeMailer(bool $shouldFail = false): void
    {
        $mails = &$this->sentMails;
        $fake = new class ($mails, $shouldFail) implements MailerInterface {
            /** @param list<Mail> $captured */
            public function __construct(
                private array &$captured,
                private readonly bool $shouldFail,
            ) {
            }

            public function send(Mail $mail): bool
            {
                if ($this->shouldFail) {
                    return false;
                }
                $this->captured[] = $mail;

                return true;
            }
        };

        $this->container->factory(MailerInterface::class, static fn (): MailerInterface => $fake);
        $instancesProp = new ReflectionProperty($this->container, 'instances');
        /** @var array<string, object> $instances */
        $instances = $instancesProp->getValue($this->container);
        unset($instances[MailerInterface::class]);
        $instancesProp->setValue($this->container, $instances);
    }

    /**
     * @param array<string, mixed> $query
     * @param array<string, string> $headers
     */
    protected function get(string $path, array $query = [], array $headers = [], bool $isHttps = false): Response
    {
        $_SERVER['REQUEST_URI'] = $path . ($query !== [] ? '?' . http_build_query($query) : '');
        $request = new Request(
            method: 'GET',
            path: $path,
            query: $query,
            headers: $headers,
            remoteAddr: '127.0.0.1',
            isHttps: $isHttps,
        );

        return $this->kernel->handle($request);
    }

    /**
     * @param array<string, mixed> $post
     * @param array<string, string> $headers
     */
    protected function post(
        string $path,
        array $post = [],
        string $body = '',
        array $headers = [],
        string $remoteAddr = '127.0.0.1',
    ): Response {
        $_SERVER['REQUEST_URI'] = $path;
        $request = new Request(
            method: 'POST',
            path: $path,
            post: $post,
            headers: $headers,
            body: $body,
            remoteAddr: $remoteAddr,
        );

        return $this->kernel->handle($request);
    }

    protected function csrfToken(string $form): string
    {
        $session = $this->container->get(Session::class);
        $session->start(false);

        return $this->container->get(CsrfTokens::class)->token($form);
    }

    protected function clearRateLimits(): void
    {
        $this->db->execute('DELETE FROM rate_limit_hit');
    }

    protected function exhaustRateLimit(string $bucket, string $action, int $max): void
    {
        $sessionId = $this->container->get(Session::class)->id();
        $key = $this->container->get(ClientKey::class)->fromSession($sessionId, $action);
        $limiter = $this->container->get(RateLimiter::class);

        for ($i = 0; $i < $max; $i++) {
            $limiter->consume($bucket, $key);
        }
    }

    protected function exhaustIpRateLimit(string $bucket, string $action, string $ip, int $max): void
    {
        $key = $this->container->get(ClientKey::class)->fromIp($ip, $action);
        $limiter = $this->container->get(RateLimiter::class);

        for ($i = 0; $i < $max; $i++) {
            $limiter->consume($bucket, $key);
        }
    }

    protected function resetSession(): void
    {
        $_SESSION = [];
    }

    private function seedOnce(): void
    {
        if (self::$seeded) {
            return;
        }
        self::$seeded = true;
        $commands = [
            'app:seed:locales',
            'app:seed:catalog',
            'app:seed:articles',
            'app:seed:projects',
            'app:seed:job-offers',
        ];
        ob_start();
        try {
            foreach ($commands as $command) {
                $exit = $this->kernel->runConsole(['console', $command]);
                self::assertSame(0, $exit, 'Échec du seed : ' . $command);
            }
        } finally {
            ob_end_clean();
        }
    }
}
