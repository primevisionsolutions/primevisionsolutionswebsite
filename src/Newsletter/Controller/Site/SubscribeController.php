<?php

declare(strict_types=1);

namespace App\Newsletter\Controller\Site;

use App\Content\Contract\ContentReaderInterface;
use App\Core\Http\RedirectResponse;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Security\RateLimiter;
use App\Core\Security\SafeUrl;
use App\Core\Session\Session;
use App\Localization\Contract\LocaleProviderInterface;
use App\Newsletter\Service\SubscriptionService;
use App\Shared\Http\JsonResult;
use App\Shared\Security\ClientKey;
use App\Shared\Security\Honeypot;

/**
 * Traite l'inscription à la newsletter depuis le pied de page (POST /newsletter) avec réponse uniforme.
 */
final class SubscribeController
{
    public function __construct(
        private readonly SubscriptionService $subscriptionService,
        private readonly Honeypot $honeypot,
        private readonly RateLimiter $rateLimiter,
        private readonly ClientKey $clientKey,
        private readonly ContentReaderInterface $content,
        private readonly Session $session,
        private readonly ?LocaleProviderInterface $locales = null,
    ) {
    }

    public function subscribe(Request $request): Response
    {
        $confirmation = $this->content->text('formulaires.confirmations.newsletter');

        if ($this->honeypot->isTriggered($request)) {
            return $this->respondOk($request, $confirmation);
        }

        if (!$this->consumeLimits($request)) {
            return $this->respondError($request, $this->content->text('formulaires.erreurs.trop_envois'), null, 429);
        }

        $rawEmail = $request->post('email');
        $email = is_scalar($rawEmail) ? trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', '', (string) $rawEmail)) : '';
        if (mb_strlen($email, 'UTF-8') > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return $this->respondError($request, $this->content->text('formulaires.erreurs.email'), 'email', 422);
        }

        $this->subscriptionService->subscribe($email, 'pied-de-page', $this->locales?->current() ?? 'fr');

        return $this->respondOk($request, $confirmation);
    }

    private function consumeLimits(Request $request): bool
    {
        $sessionKey = $this->clientKey->fromSession($this->session->id(), 'newsletter');
        $ipKey = $this->clientKey->fromIp($request->ip(), 'newsletter');

        return $this->rateLimiter->consume('newsletter_session', $sessionKey)
            && $this->rateLimiter->consume('newsletter_ip', $ipKey);
    }

    private function respondOk(Request $request, string $message): Response
    {
        if ($request->isJson()) {
            return JsonResult::ok($message);
        }

        $this->session->flash('newsletter_feedback', [
            'ok' => true,
            'message' => $message,
        ]);

        return new RedirectResponse($this->returnUrl($request), 303);
    }

    private function respondError(Request $request, string $message, ?string $field, int $statusCode): Response
    {
        if ($request->isJson()) {
            return JsonResult::error($message, $field, $statusCode);
        }

        $this->session->flash('newsletter_feedback', [
            'ok' => false,
            'message' => $message,
        ]);

        return new RedirectResponse($this->returnUrl($request), 303);
    }

    private function returnUrl(Request $request): string
    {
        $raw = $request->post('_return');
        $safe = is_string($raw) ? SafeUrl::sanitize($raw) : null;
        if ($safe === null || !str_starts_with($safe, '/')) {
            return '/#pied-newsletter';
        }

        return strtok($safe, '#') . '#pied-newsletter';
    }
}
