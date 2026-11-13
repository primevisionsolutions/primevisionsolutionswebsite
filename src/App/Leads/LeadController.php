<?php

declare(strict_types=1);

namespace App\Leads;

use App\Http\Controller\Controller;
use App\Http\Request;
use App\Http\Response;
use App\Http\RouteMatch;
use App\Http\Session\Session;
use App\Infrastructure\Security\RateLimiter;
use App\Support\Clock;
use App\Support\Lang;
use Closure;

/**
 * Point d'entrée JSON commun à tous les formulaires de lead.
 *
 * Étapes, dans l'ordre : session, méthode POST, corps JSON borné, langue, jeton CSRF, champ piège,
 * limitation (par session et par IP), puis traitement propre au formulaire.
 */
final class LeadController implements Controller
{
    private const JSON_HEADERS = [
        'Content-Type' => 'application/json; charset=utf-8',
        'Cache-Control' => 'no-store, max-age=0',
        'X-Content-Type-Options' => 'nosniff',
        'X-Robots-Tag' => 'noindex, nofollow',
    ];

    /**
     * @param Closure(int, int): ?array<string, mixed> $readJsonBody lit le corps JSON (taille et profondeur bornées)
     * @param Closure(): string                         $pageLanguage langue courante du site
     */
    public function __construct(
        private readonly LeadForm $form,
        private readonly Session $session,
        private readonly RateLimiter $rateLimiter,
        private readonly Clock $clock,
        private readonly Closure $readJsonBody,
        private readonly Closure $pageLanguage,
        private readonly string $recipient,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function jsonResponse(int $status, array $data): Response
    {
        $body = (string) json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return new Response($body, $status, self::JSON_HEADERS);
    }

    public function __invoke(Request $request, RouteMatch $route): Response
    {
        $this->session->start();
        $policy = $this->form->policy();
        $lang = $this->form->language([], Lang::from(($this->pageLanguage)()));

        if (!$request->isMethod('POST')) {
            return self::fail(405, $lang->pick('Méthode non autorisée.', 'Method not allowed.', 'Metodo non consentito.'));
        }

        $input = ($this->readJsonBody)($policy->maxBodyBytes, $policy->maxJsonDepth);
        if (!is_array($input)) {
            return self::fail(400, LeadPolicy::say($policy->invalidPayload, $lang));
        }
        $lang = $this->form->language($input, $lang);

        $expected = $this->session->get($policy->csrfKey);
        if (empty($expected) || !hash_equals((string) $expected, (string) ($input['csrf'] ?? ''))) {
            return self::fail(403, LeadPolicy::say($policy->sessionExpired, $lang));
        }

        if (!empty($input['website'])) { // champ invisible : seuls les robots le remplissent
            return self::jsonResponse(200, ['ok' => true, 'message' => LeadPolicy::say($policy->honeypot, $lang)]);
        }

        $now = $this->clock->now();
        $since = $now->getTimestamp() - $policy->windowSeconds;
        $history = $this->session->get($policy->historyKey, []);
        $recent = array_values(array_filter(
            is_array($history) ? $history : [],
            static fn (mixed $t): bool => is_int($t) && $t > $since,
        ));
        if (count($recent) >= $policy->maxPerSession
            || !$this->rateLimiter->allow($policy->rateLimitKey, $policy->maxPerIp, $policy->windowSeconds)) {
            return self::fail(429, LeadPolicy::say($policy->tooManyRequests, $lang));
        }

        $context = new LeadContext($lang, $now, $this->recipient, $this->session, $policy, $recent);

        return $this->form->handle($input, $context);
    }

    private static function fail(int $status, string $message): Response
    {
        return self::jsonResponse($status, ['ok' => false, 'message' => $message]);
    }
}
