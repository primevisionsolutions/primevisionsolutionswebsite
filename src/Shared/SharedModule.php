<?php

declare(strict_types=1);

namespace App\Shared;

use App\Core\Config\Config;
use App\Core\Container;
use App\Core\Http\SafeHttpClient;
use App\Core\Log\Logger;
use App\Core\ModuleInterface;
use App\Core\Routing\RouteCollector;
use App\Shared\Security\ClientKey;
use App\Shared\Security\HumanVerifierInterface;
use App\Shared\Security\TurnstileVerifier;
use App\Shared\Text\AdminTranslations;

/**
 * Enregistre les services transverses partagés par l'ensemble des modules.
 */
final class SharedModule implements ModuleInterface
{
    public function register(Container $container): void
    {
        $container->factory(HumanVerifierInterface::class, static function (Container $c): HumanVerifierInterface {
            /** @var Config $config */
            $config = $c->get(Config::class);
            $turnstile = $config->array('turnstile');
            /** @var SafeHttpClient $httpClient */
            $httpClient = $c->get(SafeHttpClient::class);
            /** @var Logger $logger */
            $logger = $c->get(Logger::class);

            return new TurnstileVerifier(
                secretKey: (string) ($turnstile['secret'] ?? ''),
                env: $config->string('env', 'production'),
                httpClient: $httpClient,
                logger: $logger,
            );
        });

        $container->factory(ClientKey::class, static function (Container $c): ClientKey {
            /** @var Config $config */
            $config = $c->get(Config::class);

            return new ClientKey(
                secret: $config->string('secret', ''),
                env: $config->string('env', 'production'),
            );
        });

        $container->factory(AdminTranslations::class, static function (Container $c): AdminTranslations {
            /** @var Config $config */
            $config = $c->get(Config::class);
            $paths = $config->array('paths');
            $dir = ltrim((string) ($paths['translations'] ?? 'translations'), '/\\');

            return new AdminTranslations(dirname(__DIR__, 2) . '/' . $dir . '/admin.fr.php');
        });
    }

    public function routes(RouteCollector $routes): void
    {
    }
}
