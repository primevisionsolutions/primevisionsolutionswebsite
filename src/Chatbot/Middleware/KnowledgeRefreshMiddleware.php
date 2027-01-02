<?php

declare(strict_types=1);

namespace App\Chatbot\Middleware;

use App\Chatbot\Service\KnowledgeBuilder;
use App\Core\Http\MiddlewareInterface;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Log\Logger;
use App\Settings\Contract\SettingsInterface;
use App\Settings\Enum\SettingKey;
use Closure;
use Throwable;

/**
 * Reconstruit la mémoire du chatbot après un enregistrement au dashboard, jamais pendant la visite du site.
 */
final class KnowledgeRefreshMiddleware implements MiddlewareInterface
{
    /** Écrans dont un enregistrement ne change rien à ce que le site publie. */
    private const array IGNORED_PREFIXES = [
        'admin_chatbot_', 'admin_login', 'admin_logout', 'admin_leads', 'admin_applications', 'admin_newsletter',
        'admin_security', 'admin_account', 'admin_media', 'admin_team',
    ];

    public function __construct(
        private readonly SettingsInterface $settings,
        private readonly KnowledgeBuilder $builder,
        private readonly Logger $logger,
    ) {
    }

    public function process(Request $request, Closure $next): Response
    {
        $response = $next($request);
        if ($this->changesContent($request, $response)) {
            try {
                $this->builder->rebuild();
            } catch (Throwable $exception) {
                $this->logger->error('Mémoire du chatbot non reconstruite.', ['class' => $exception::class]);
            }
        }

        return $response;
    }

    private function changesContent(Request $request, Response $response): bool
    {
        if ($request->method() !== 'POST' || $request->attribute('_route_role') === null || $response->statusCode() >= 400) {
            return false;
        }
        $route = (string) $request->attribute('_route');
        foreach (self::IGNORED_PREFIXES as $prefix) {
            if (str_starts_with($route, $prefix)) {
                return false;
            }
        }

        return (bool) $this->settings->get(SettingKey::ChatbotEnabled);
    }
}
