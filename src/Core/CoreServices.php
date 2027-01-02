<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Cache\FileCache;
use App\Core\Config\Config;
use App\Core\Console\CommandInterface;
use App\Core\Database\Database;
use App\Core\Database\MigrateCommand;
use App\Core\Database\Migrator;
use App\Core\Error\ErrorMiddleware;
use App\Core\Error\ErrorPageInterface;
use App\Core\Log\Logger;
use App\Core\Mail\MailerInterface;
use App\Core\Mail\SmtpMailer;
use App\Core\Routing\RouteCollector;
use App\Core\Routing\Router;
use App\Core\Routing\UrlGenerator;
use App\Core\Security\CsrfMiddleware;
use App\Core\Security\CsrfTokens;
use App\Core\Security\RateLimiter;
use App\Core\Security\SecurityHeadersMiddleware;
use App\Core\Session\Session;
use App\Core\Session\SessionMiddleware;
use App\Core\View\ViewFactory;
use App\Core\View\ViewHelperInterface;

/**
 * Enregistre les services du noyau, du routage et des vues dans le conteneur.
 */
final class CoreServices
{
    /**
     * @param callable(string): array<mixed> $loadConfig
     */
    public function __construct(
        private readonly string $projectRoot,
        private readonly Config $appConfig,
        private readonly mixed $loadConfig,
    ) {
    }

    public function register(Container $container): void
    {
        $logger = new Logger($this->path('logs', 'var/log'));
        $this->assertProductionConfig($logger);

        $container->factory(Config::class, fn (): Config => $this->appConfig);
        $container->factory(Logger::class, static fn (): Logger => $logger);
        $container->factory(FileCache::class, fn (): FileCache => new FileCache($this->path('cache', 'var/cache')));
        $container->factory(Session::class, fn (): Session => new Session($this->path('sessions', 'var/sessions')));

        $this->registerDatabaseAndSecurity($container);
        $this->registerMailerAndMiddlewares($container);

        $container->tag(CommandInterface::class, MigrateCommand::class);
    }

    public function registerRoutingAndViews(Container $container): void
    {
        $container->factory(Router::class, static function (Container $c): Router {
            /** @var RouteCollector $collector */
            $collector = $c->get(RouteCollector::class);

            return new Router($collector->all());
        });

        $container->factory(UrlGenerator::class, function (Container $c): UrlGenerator {
            /** @var RouteCollector $collector */
            $collector = $c->get(RouteCollector::class);

            return new UrlGenerator($collector->all(), $this->appConfig->string('url', 'http://localhost'));
        });

        $container->factory(ViewFactory::class, function (Container $c): ViewFactory {
            /** @var UrlGenerator $urls */
            $urls = $c->get(UrlGenerator::class);
            /** @var CsrfTokens $csrf */
            $csrf = $c->get(CsrfTokens::class);
            $providers = [];
            foreach ($c->tagged(ViewHelperInterface::class) as $provider) {
                if ($provider instanceof ViewHelperInterface) {
                    $providers[] = $provider;
                }
            }

            return new ViewFactory(
                templatesDir: $this->path('templates', 'templates'),
                urls: $urls,
                csrfTokens: $csrf,
                env: $this->appConfig->string('env', 'production'),
                release: $this->appConfig->string('release', 'dev'),
                helperProviders: $providers,
            );
        });
    }

    private function assertProductionConfig(Logger $logger): void
    {
        if ($this->appConfig->string('env', 'production') !== 'production') {
            return;
        }

        $db = $this->appConfig->array('db');
        $appUrl = $this->appConfig->string('url', '');
        $required = new Config([
            'APP_SECRET' => $this->appConfig->string('secret', ''),
            'APP_URL' => $appUrl,
            'DB_NAME' => (string) ($db['name'] ?? ''),
            'DB_USER' => (string) ($db['user'] ?? ''),
        ]);

        $required->string('APP_SECRET', required: true);
        $required->string('APP_URL', required: true);
        $required->string('DB_NAME', required: true);
        $required->string('DB_USER', required: true);

        $scheme = strtolower((string) parse_url($appUrl, PHP_URL_SCHEME));
        $host = strtolower((string) parse_url($appUrl, PHP_URL_HOST));
        if ($scheme === 'http' || in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
            $logger->warning('Configuration APP_URL non sécurisée ou locale en production.', [
                'scheme' => $scheme,
                'host' => $host,
            ]);
        }
    }

    private function registerDatabaseAndSecurity(Container $container): void
    {
        $container->factory(Database::class, function (): Database {
            $db = $this->appConfig->array('db');

            return new Database(
                host: (string) ($db['host'] ?? '127.0.0.1'),
                port: (int) ($db['port'] ?? 3306),
                name: (string) ($db['name'] ?? ''),
                user: (string) ($db['user'] ?? ''),
                password: (string) ($db['password'] ?? ''),
            );
        });

        $container->factory(Migrator::class, function (Container $c): Migrator {
            /** @var Database $database */
            $database = $c->get(Database::class);

            return new Migrator($database, $this->path('migrations', 'migrations'));
        });

        $container->factory(RateLimiter::class, function (Container $c): RateLimiter {
            /** @var Database $database */
            $database = $c->get(Database::class);
            /** @var array<string, array{max: int, window: int}> $limits */
            $limits = ($this->loadConfig)('rate_limits.php');

            return new RateLimiter($database, $limits);
        });
    }

    private function registerMailerAndMiddlewares(Container $container): void
    {
        $container->factory(MailerInterface::class, function (Container $c): MailerInterface {
            $smtp = $this->appConfig->array('smtp');
            /** @var Logger $logger */
            $logger = $c->get(Logger::class);

            return new SmtpMailer(
                host: (string) ($smtp['host'] ?? ''),
                port: (int) ($smtp['port'] ?? 587),
                username: (string) ($smtp['user'] ?? ''),
                password: (string) ($smtp['password'] ?? ''),
                fromAddress: (string) ($smtp['from'] ?? ''),
                fromName: 'Prime Vision Solutions',
                logger: $logger,
            );
        });

        $container->factory(ErrorMiddleware::class, function (Container $c): ErrorMiddleware {
            /** @var Logger $logger */
            $logger = $c->get(Logger::class);

            return new ErrorMiddleware(
                logger: $logger,
                env: $this->appConfig->string('env', 'production'),
                errorPage: static function () use ($c): ErrorPageInterface {
                    /** @var ErrorPageInterface $page */
                    $page = $c->get(ErrorPageInterface::class);

                    return $page;
                },
            );
        });

        $container->factory(SecurityHeadersMiddleware::class, fn (): SecurityHeadersMiddleware => new SecurityHeadersMiddleware(
            securityConfig: ($this->loadConfig)('security.php'),
            env: $this->appConfig->string('env', 'production'),
        ));

        $container->factory(SessionMiddleware::class, static function (Container $c): SessionMiddleware {
            /** @var Session $session */
            $session = $c->get(Session::class);

            return new SessionMiddleware($session);
        });

        $container->factory(CsrfMiddleware::class, static function (Container $c): CsrfMiddleware {
            /** @var CsrfTokens $tokens */
            $tokens = $c->get(CsrfTokens::class);

            return new CsrfMiddleware($tokens);
        });
    }

    private function path(string $key, string $defaultRelative): string
    {
        $paths = $this->appConfig->array('paths');
        $relative = (string) ($paths[$key] ?? $defaultRelative);

        return rtrim($this->projectRoot, '/\\') . '/' . ltrim($relative, '/\\');
    }
}
