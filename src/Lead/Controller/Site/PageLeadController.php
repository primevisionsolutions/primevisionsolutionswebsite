<?php

declare(strict_types=1);

namespace App\Lead\Controller\Site;

use App\Content\Contract\ContentReaderInterface;
use App\Core\Http\RedirectResponse;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Security\RateLimiter;
use App\Core\Security\SafeUrl;
use App\Core\Session\Session;
use App\Lead\Contract\LeadInput;
use App\Lead\Contract\LeadRecorderInterface;
use App\Lead\Form\PageLeadForm;
use App\Shared\Http\JsonResult;
use App\Shared\Security\ClientKey;
use App\Shared\Security\Honeypot;
use App\Shared\Security\HumanVerifierInterface;

/**
 * Traite le formulaire de demande de bas de page (POST /demande) en JSON ou par redirection.
 */
final class PageLeadController
{
    public function __construct(
        private readonly PageLeadForm $form,
        private readonly LeadRecorderInterface $recorder,
        private readonly Honeypot $honeypot,
        private readonly HumanVerifierInterface $humanVerifier,
        private readonly RateLimiter $rateLimiter,
        private readonly ClientKey $clientKey,
        private readonly ContentReaderInterface $content,
        private readonly Session $session,
    ) {
    }

    public function submit(Request $request): Response
    {
        if ($this->honeypot->isTriggered($request)) {
            return $this->respondOk($request, $this->content->text('formulaires.confirmations.demande_simple'));
        }

        if (!$this->consumeLimits($request)) {
            return $this->respondError($request, $this->content->text('formulaires.erreurs.trop_envois'), null, 429, $this->rawOld($request));
        }

        if (!$this->humanVerifier->verify($request)) {
            return $this->respondError($request, $this->content->text('formulaires.erreurs.verification'), null, 422, $this->rawOld($request));
        }

        $result = $this->form->handle($request);
        if (!$result->isValid()) {
            $errors = $result->errors();
            $firstField = array_key_first($errors);
            $firstMessage = $firstField !== null ? $errors[$firstField] : $this->content->text('formulaires.erreurs.echec_envoi');

            return $this->respondError($request, $firstMessage, is_string($firstField) ? $firstField : null, 422, $result->old(), $errors);
        }

        /** @var LeadInput $input */
        $input = $result->data();
        $receipt = $this->recorder->record($input);
        $message = str_replace(
            '{ref}',
            $receipt->reference,
            $this->content->text('formulaires.confirmations.demande_reference'),
        );

        return $this->respondOk($request, $message, $receipt->reference);
    }

    private function consumeLimits(Request $request): bool
    {
        $sessionKey = $this->clientKey->fromSession($this->session->id(), 'contact');
        $ipKey = $this->clientKey->fromIp($request->ip(), 'contact');

        return $this->rateLimiter->consume('contact_session', $sessionKey)
            && $this->rateLimiter->consume('contact_ip', $ipKey);
    }

    private function respondOk(Request $request, string $message, ?string $ref = null): Response
    {
        if ($request->isJson()) {
            return JsonResult::ok($message, $ref);
        }

        $this->session->flash('lead_form_feedback', [
            'ok' => true,
            'message' => $message,
            'old' => [],
            'errors' => [],
        ]);

        return new RedirectResponse($this->returnUrl($request), 303);
    }

    /**
     * @param array<string, mixed> $old
     * @param array<string, string> $errors
     */
    private function respondError(
        Request $request,
        string $message,
        ?string $field,
        int $statusCode,
        array $old = [],
        array $errors = [],
    ): Response {
        if ($request->isJson()) {
            return JsonResult::error($message, $field, $statusCode);
        }

        $this->session->flash('lead_form_feedback', [
            'ok' => false,
            'message' => $errors !== [] ? '' : $message,
            'old' => $old,
            'errors' => $errors,
        ]);

        return new RedirectResponse($this->returnUrl($request), 303);
    }

    /**
     * @return array<string, mixed>
     */
    private function rawOld(Request $request): array
    {
        return [
            'nom' => is_scalar($request->post('nom')) ? trim((string) $request->post('nom')) : '',
            'email' => is_scalar($request->post('email')) ? trim((string) $request->post('email')) : '',
            'projet' => is_scalar($request->post('projet')) ? trim((string) $request->post('projet')) : '',
            'consent' => is_scalar($request->post('consent')) && trim((string) $request->post('consent')) !== '',
        ];
    }

    private function returnUrl(Request $request): string
    {
        $raw = $request->post('_return');
        $safe = is_string($raw) ? SafeUrl::sanitize($raw) : null;
        if ($safe === null || !str_starts_with($safe, '/')) {
            return '/#demande';
        }

        return strtok($safe, '#') . '#demande';
    }
}
