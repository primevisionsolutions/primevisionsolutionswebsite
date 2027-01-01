<?php

declare(strict_types=1);

namespace App\SiteAudit\Controller\Site;

use App\Content\Contract\ContentReaderInterface;
use App\Core\Http\RedirectResponse;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Security\RateLimiter;
use App\Core\Session\Session;
use App\Lead\Contract\LeadInput;
use App\Lead\Contract\LeadRecorderInterface;
use App\Lead\Contract\LeadSource;
use App\Localization\Contract\LocaleResolverInterface;
use App\Shared\Http\JsonResult;
use App\Shared\Security\ClientKey;
use App\Shared\Security\Honeypot;
use App\Shared\Security\HumanVerifierInterface;
use App\SiteAudit\Dto\AuditLeadInput;
use App\SiteAudit\Dto\AuditReport;
use App\SiteAudit\Form\AuditLeadForm;
use App\SiteAudit\Http\AuditFetchException;
use App\SiteAudit\Http\UrlNormalizer;
use App\SiteAudit\Service\ReportSigner;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Enregistre une demande de relecture d'audit (POST /audit-lead) avec résumé optionnel du rapport signé.
 */
final class AuditLeadController
{
    public function __construct(
        private readonly AuditLeadForm $form,
        private readonly ReportSigner $signer,
        private readonly UrlNormalizer $normalizer,
        private readonly LeadRecorderInterface $recorder,
        private readonly Honeypot $honeypot,
        private readonly HumanVerifierInterface $humanVerifier,
        private readonly RateLimiter $rateLimiter,
        private readonly ClientKey $clientKey,
        private readonly ContentReaderInterface $content,
        private readonly LocaleResolverInterface $locales,
        private readonly Session $session,
    ) {
    }

    public function submit(Request $request): Response
    {
        $locale = $this->locales->current();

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
            $firstMessage = $firstField !== null ? $errors[$firstField] : $this->content->text('formulaires.erreurs.echec_envoi', $locale);

            return $this->respondError($request, $firstMessage, is_string($firstField) ? $firstField : null, 422, $result->old(), $errors);
        }

        /** @var AuditLeadInput $input */
        $input = $result->data();
        $report = $this->resolveSignedReport($input);
        if ($report === false) {
            return $this->respondError($request, $this->content->text('audit.erreurs.rapport_expire', $locale), null, 422, $result->old());
        }

        $receipt = $this->recorder->record($this->buildLeadInput($input, $report, $locale));
        $message = str_replace('{ref}', $receipt->reference, $this->content->text('formulaires.confirmations.demande_reference', $locale));

        return $this->respondOk($request, $message, $receipt->reference);
    }

    private function resolveSignedReport(AuditLeadInput $input): AuditReport|null|false
    {
        if ($input->reportJson === '' && $input->reportSignature === '') {
            return null;
        }

        $report = $this->signer->verify($input->reportJson, $input->reportSignature);
        if ($report === null) {
            return false;
        }

        try {
            $normalized = $this->normalizer->normalize($input->url);
            if ($normalized['host'] !== strtolower($report->host)) {
                return null;
            }
        } catch (AuditFetchException) {
            return null;
        }

        return $report;
    }

    private function buildLeadInput(AuditLeadInput $input, ?AuditReport $report, string $locale): LeadInput
    {
        $details = ['site' => $input->url];
        if ($report !== null) {
            $domains = [];
            foreach ($report->domains as $domain) {
                $domains[$domain['code']] = $domain['points'] . '/' . $domain['max'];
            }
            $details['audit'] = ['score' => $report->score, 'domains' => $domains];
        }

        return new LeadInput(
            source: LeadSource::Audit,
            name: $input->name,
            email: $input->email,
            phone: $input->phone !== '' ? $input->phone : null,
            company: $input->company !== '' ? $input->company : null,
            message: $this->buildMessage($input, $report),
            serviceCode: null,
            details: $details,
            consentAt: new DateTimeImmutable('now', new DateTimeZone('UTC')),
            locale: $locale,
        );
    }

    private function buildMessage(AuditLeadInput $input, ?AuditReport $report): string
    {
        $lines = [];
        if ($report !== null) {
            $lines[] = $this->content->text('emails.audit_resume.titre', 'fr');
            $lines[] = $this->content->text('emails.audit_resume.site', 'fr') . ' : ' . $report->url;
            $lines[] = $this->content->text('emails.audit_resume.note', 'fr') . ' : ' . $report->score . '/100';

            $domainParts = [];
            foreach ($report->domains as $domain) {
                $domainParts[] = $domain['label'] . ' ' . $domain['points'] . '/' . $domain['max'];
            }
            $lines[] = $this->content->text('emails.audit_resume.domaines', 'fr') . ' : ' . implode(', ', $domainParts);
            $lines[] = $this->content->text('emails.audit_resume.priorites', 'fr') . ' : ' . $this->topPrioritiesText($report);
        } else {
            $lines[] = $this->content->text('emails.audit_resume.site', 'fr') . ' : ' . $input->url;
        }

        if ($input->priority !== '') {
            $lines[] = '';
            $lines[] = $this->content->text('emails.audit_resume.priorite_visiteur', 'fr') . ' : ' . $input->priority;
        }

        return implode("\n", $lines);
    }

    private function topPrioritiesText(AuditReport $report): string
    {
        $names = [];
        foreach ($this->content->items('audit.points.liste', 'fr') as $item) {
            $code = (string) ($item['code'] ?? '');
            if ($code !== '') {
                $names[$code] = (string) ($item['action'] ?? ($item['nom'] ?? $code));
            }
        }

        $ranked = [];
        foreach ($report->checks as $index => $check) {
            $gain = $check->max - $check->points;
            if ($gain > 0) {
                $ranked[] = ['index' => $index, 'gain' => $gain, 'label' => $names[$check->code] ?? $check->code];
            }
        }
        usort($ranked, static fn (array $a, array $b): int => ($b['gain'] <=> $a['gain']) ?: ($a['index'] <=> $b['index']));
        $top = array_slice($ranked, 0, 3);
        if ($top === []) {
            return $this->content->text('emails.audit_resume.aucune_priorite', 'fr');
        }

        return implode(' ; ', array_map(static fn (array $r): string => $r['label'] . ' (+' . $r['gain'] . ')', $top));
    }

    private function consumeLimits(Request $request): bool
    {
        $sessionKey = $this->clientKey->fromSession($this->session->id(), 'audit_lead');
        $ipKey = $this->clientKey->fromIp($request->ip(), 'audit_lead');

        return $this->rateLimiter->consume('audit_lead_session', $sessionKey)
            && $this->rateLimiter->consume('audit_lead_ip', $ipKey);
    }

    private function respondOk(Request $request, string $message, ?string $ref = null): Response
    {
        if ($request->isJson()) {
            return JsonResult::ok($message, $ref);
        }

        $this->session->flash('audit_lead_feedback', ['ok' => true, 'message' => $message, 'old' => [], 'errors' => []]);

        return new RedirectResponse('/audit-gratuit#relecture', 303);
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

        $this->session->flash('audit_lead_feedback', ['ok' => false, 'message' => $errors !== [] ? '' : $message, 'old' => $old, 'errors' => $errors]);

        return new RedirectResponse('/audit-gratuit#relecture', 303);
    }
}
