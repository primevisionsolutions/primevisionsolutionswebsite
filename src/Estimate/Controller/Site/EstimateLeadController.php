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
use App\Estimate\Dto\EstimateLeadInput;
use App\Estimate\Dto\EstimateResult;
use App\Estimate\Form\EstimateLeadForm;
use App\Estimate\Service\EstimateCalculator;
use App\Lead\Contract\LeadInput;
use App\Lead\Contract\LeadRecorderInterface;
use App\Lead\Contract\LeadSource;
use App\Localization\Contract\LocaleProviderInterface;
use App\Shared\Http\JsonResult;
use App\Shared\Security\ClientKey;
use App\Shared\Security\Honeypot;
use App\Shared\Security\HumanVerifierInterface;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Enregistre une demande de devis issue du simulateur (POST /simulateur-lead) avec recalcul serveur.
 */
final class EstimateLeadController
{
    private const int MAX_BODY_BYTES = 65536;

    public function __construct(
        private readonly EstimateLeadForm $form,
        private readonly EstimateCalculator $calculator,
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
        if ($this->isBodyTooLarge($request)) {
            return $this->respondError($request, $this->tokens->replace($this->content->text('formulaires.erreurs.echec_envoi', $locale)), null, 413);
        }

        if ($this->honeypot->isTriggered($request)) {
            return $this->respondOk($request, $this->content->text('formulaires.confirmations.demande_simple', $locale));
        }

        if (!$this->consumeLimits($request)) {
            return $this->respondError($request, $this->content->text('formulaires.erreurs.trop_envois', $locale), null, 429, $this->form->read($request));
        }

        if (!$this->humanVerifier->verify($request)) {
            return $this->respondError($request, $this->content->text('formulaires.erreurs.verification', $locale), null, 422, $this->form->read($request));
        }

        $result = $this->form->handle($request);
        if (!$result->isValid()) {
            $errors = $result->errors();
            $firstField = array_key_first($errors);
            $firstMessage = $firstField !== null
                ? $errors[$firstField]
                : $this->tokens->replace($this->content->text('formulaires.erreurs.echec_envoi', $locale));

            return $this->respondError($request, $firstMessage, is_string($firstField) ? $firstField : null, 422, $result->old(), $errors);
        }

        /** @var EstimateLeadInput $input */
        $input = $result->data();
        $estimate = $this->calculator->calculate($input->estimate, 'fr');
        $receipt = $this->recorder->record($this->buildLeadInput($input, $estimate, $locale));
        $message = str_replace('{ref}', $receipt->reference, $this->content->text('formulaires.confirmations.demande_reference', $locale));

        return $this->respondOk($request, $message, $receipt->reference);
    }

    private function buildLeadInput(EstimateLeadInput $input, EstimateResult $estimate, string $locale): LeadInput
    {
        return new LeadInput(
            source: LeadSource::Estimate,
            name: $input->name,
            email: $input->email,
            phone: $input->phone !== '' ? $input->phone : null,
            company: $input->company !== '' ? $input->company : null,
            message: $this->buildMessage($input, $estimate),
            serviceCode: $estimate->input->service,
            details: $estimate->toDetailsArray(),
            consentAt: new DateTimeImmutable('now', new DateTimeZone('UTC')),
            locale: $locale,
        );
    }

    private function buildMessage(EstimateLeadInput $input, EstimateResult $estimate): string
    {
        $includedLabel = $this->content->text('emails.estimation_resume.compris', 'fr');
        $monthShort = $this->content->text('simulateur.devis.mois_court', 'fr');
        $lines = [
            $this->content->text('emails.estimation_resume.titre', 'fr'),
            $this->content->text('emails.estimation_resume.projet', 'fr') . ' : ' . $estimate->serviceName . ', ' . $estimate->tierName,
            $this->content->text('emails.estimation_resume.detail', 'fr') . ' :',
        ];

        foreach ($estimate->lines as $line) {
            $price = ($line->included || $line->minHt === 0)
                ? $includedLabel
                : ($line->monthly
                    ? EstimateCalculator::formatEuro($line->minHt) . $monthShort
                    : EstimateCalculator::formatEuro($line->minHt));
            $lines[] = '- ' . $line->label . ' (' . $price . ')';
        }

        $range = EstimateCalculator::formatEuro($estimate->minHt) . ' à ' . EstimateCalculator::formatEuro($estimate->maxHt);
        $plan = $estimate->planMonthlyHt > 0
            ? $estimate->planName . ', ' . EstimateCalculator::formatEuro($estimate->planMonthlyHt) . ' ' . $this->content->text('simulateur.devis.par_mois', 'fr')
            : $this->content->text('emails.estimation_resume.sans_forfait', 'fr');

        $lines[] = $this->content->text('emails.estimation_resume.fourchette', 'fr') . ' : ' . $range;
        $lines[] = $this->content->text('emails.estimation_resume.delai', 'fr') . ' : ' . $this->calculator->formatDelay($estimate->minWeeks, $estimate->maxWeeks, 'fr');
        $lines[] = $this->content->text('emails.estimation_resume.suivi', 'fr') . ' : ' . $plan;

        if ($input->note !== '') {
            $lines[] = '';
            $lines[] = $this->content->text('emails.estimation_resume.note_visiteur', 'fr') . ' : ' . $input->note;
        }

        return implode("\n", $lines);
    }

    private function isBodyTooLarge(Request $request): bool
    {
        $length = (int) ($request->header('content-length') ?? '0');

        return $length > self::MAX_BODY_BYTES || strlen($request->body()) > self::MAX_BODY_BYTES;
    }

    private function consumeLimits(Request $request): bool
    {
        $sessionKey = $this->clientKey->fromSession($this->session->id(), 'estimate_lead');
        $ipKey = $this->clientKey->fromIp($request->ip(), 'estimate_lead');

        return $this->rateLimiter->consume('estimate_lead_session', $sessionKey)
            && $this->rateLimiter->consume('estimate_lead_ip', $ipKey);
    }

    private function respondOk(Request $request, string $message, ?string $ref = null): Response
    {
        if ($request->isJson()) {
            return JsonResult::ok($message, $ref);
        }

        $this->session->flash('estimate_lead_feedback', ['ok' => true, 'message' => $message, 'old' => [], 'errors' => []]);

        return new RedirectResponse('/simulateur#devis', 303);
    }

    /**
     * @param array<string, mixed> $old
     * @param array<string, string> $errors
     */
    private function respondError(Request $request, string $message, ?string $field, int $statusCode, array $old = [], array $errors = []): Response
    {
        if ($request->isJson()) {
            return JsonResult::error($message, $field, $statusCode);
        }

        $this->session->flash('estimate_lead_feedback', ['ok' => false, 'message' => $errors !== [] ? '' : $message, 'old' => $old, 'errors' => $errors]);

        return new RedirectResponse('/simulateur#devis', 303);
    }
}
