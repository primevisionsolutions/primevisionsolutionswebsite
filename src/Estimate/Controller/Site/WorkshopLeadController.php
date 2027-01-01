<?php

declare(strict_types=1);

namespace App\Estimate\Controller\Site;

use App\Content\Contract\ContentReaderInterface;
use App\Content\Contract\TokenReplacerInterface;
use App\Core\Http\RedirectResponse;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Security\RateLimiter;
use App\Core\Session\Session;
use App\Estimate\Contract\WorkshopSourceInterface;
use App\Estimate\Form\EstimateLeadForm;
use App\Estimate\Service\WorkshopLeadHandler;
use App\Lead\Contract\LeadInput;
use App\Lead\Contract\LeadRecorderInterface;
use App\Localization\Contract\LocaleProviderInterface;
use App\Shared\Http\JsonResult;
use App\Shared\Security\ClientKey;
use App\Shared\Security\Honeypot;
use App\Shared\Security\HumanVerifierInterface;

/**
 * Enregistre une demande de devis issue d'un outil interactif (POST /atelier-lead) avec recalcul serveur.
 */
final class WorkshopLeadController
{
    private const int MAX_BODY_BYTES = 65536;

    public function __construct(
        private readonly WorkshopLeadHandler $handler,
        private readonly EstimateLeadForm $form,
        private readonly LeadRecorderInterface $recorder,
        private readonly Honeypot $honeypot,
        private readonly HumanVerifierInterface $humanVerifier,
        private readonly RateLimiter $rateLimiter,
        private readonly ClientKey $clientKey,
        private readonly ContentReaderInterface $content,
        private readonly TokenReplacerInterface $tokens,
        private readonly LocaleProviderInterface $locales,
        private readonly Session $session,
    ) {
    }

    public function submit(Request $request): Response
    {
        $locale = $this->locales->current();
        $source = $this->handler->findSource($request);
        if ($source === null) {
            $message = $this->tokens->replace($this->content->text('formulaires.erreurs.echec_envoi', $locale));
            if ($request->isJson()) {
                return JsonResult::error($message, 'source', 422);
            }
            $this->session->flash('atelier_lead_feedback', ['ok' => false, 'message' => $message, 'old' => $this->form->read($request), 'errors' => []]);

            return new RedirectResponse('/', 303);
        }
        if ($this->isBodyTooLarge($request)) {
            return $this->respondError($request, $source, $this->tokens->replace($this->content->text('formulaires.erreurs.echec_envoi', $locale)), null, 413);
        }

        if ($this->honeypot->isTriggered($request)) {
            return $this->respondOk($request, $source, $this->content->text('formulaires.confirmations.demande_simple', $locale));
        }

        if (!$this->consumeLimits($request)) {
            return $this->respondError($request, $source, $this->content->text('formulaires.erreurs.trop_envois', $locale), null, 429, $this->form->read($request));
        }

        if (!$this->humanVerifier->verify($request)) {
            return $this->respondError($request, $source, $this->content->text('formulaires.erreurs.verification', $locale), null, 422, $this->form->read($request));
        }

        $result = $this->handler->handle($request, $source, $locale);
        if (!$result->isValid()) {
            $errors = $result->errors();
            $firstField = (string) array_key_first($errors);

            return $this->respondError($request, $source, $errors[$firstField] ?? '', $firstField, 422, $result->old(), $errors);
        }

        /** @var LeadInput $lead */
        $lead = $result->data();
        $receipt = $this->recorder->record($lead);
        $message = str_replace('{ref}', $receipt->reference, $this->content->text('formulaires.confirmations.demande_reference', $locale));

        return $this->respondOk($request, $source, $message, $receipt->reference);
    }

    private function isBodyTooLarge(Request $request): bool
    {
        $length = (int) ($request->header('content-length') ?? '0');

        return $length > self::MAX_BODY_BYTES || strlen($request->body()) > self::MAX_BODY_BYTES;
    }

    private function consumeLimits(Request $request): bool
    {
        $sessionKey = $this->clientKey->fromSession($this->session->id(), 'atelier_lead');
        $ipKey = $this->clientKey->fromIp($request->ip(), 'atelier_lead');

        return $this->rateLimiter->consume('atelier_lead_session', $sessionKey)
            && $this->rateLimiter->consume('atelier_lead_ip', $ipKey);
    }

    private function respondOk(Request $request, WorkshopSourceInterface $source, string $message, ?string $ref = null): Response
    {
        if ($request->isJson()) {
            return JsonResult::ok($message, $ref);
        }

        $this->session->flash('atelier_lead_feedback', ['ok' => true, 'message' => $message, 'old' => [], 'errors' => []]);

        return new RedirectResponse($source->returnUrl(), 303);
    }

    /**
     * @param array<string, mixed> $old
     * @param array<string, string> $errors
     */
    private function respondError(Request $request, WorkshopSourceInterface $source, string $message, ?string $field, int $statusCode, array $old = [], array $errors = []): Response
    {
        if ($request->isJson()) {
            return JsonResult::error($message, $field, $statusCode);
        }

        $displayMessage = ($errors !== [] && !isset($errors['source'])) ? '' : $message;
        $this->session->flash('atelier_lead_feedback', ['ok' => false, 'message' => $displayMessage, 'old' => $old, 'errors' => $errors]);

        return new RedirectResponse($source->returnUrl(), 303);
    }
}
