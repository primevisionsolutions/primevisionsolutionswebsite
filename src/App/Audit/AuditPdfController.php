<?php

declare(strict_types=1);

namespace App\Audit;

use App\Http\Controller\Controller;
use App\Http\FileResponse;
use App\Http\PayloadReader;
use App\Http\Request;
use App\Http\Response;
use App\Http\RouteMatch;
use App\Http\Session\Session;
use App\Infrastructure\Security\RateLimiter;
use App\Support\Lang;
use App\Support\Text;
use Closure;

/**
 * Téléchargement du rapport d'audit en PDF (/audit-pdf) : le rapport doit porter une signature valide.
 */
final class AuditPdfController implements Controller
{
    private const MAX_BODY = 262144;

    /**
     * @param Closure(): string $pageLanguage
     */
    public function __construct(
        private readonly SiteAuditor $auditor,
        private readonly Session $session,
        private readonly RateLimiter $rateLimiter,
        private readonly Closure $pageLanguage,
    ) {
    }

    public function __invoke(Request $request, RouteMatch $route): Response
    {
        $this->session->start();
        $lang = Lang::from(($this->pageLanguage)());
        if (!$request->isMethod('POST')) {
            return FileResponse::text(405, $lang->pick('Méthode non autorisée.', 'Method not allowed.', 'Metodo non consentito.'));
        }

        [$input, $formCsrf] = PayloadReader::read($request, self::MAX_BODY, 24);
        $reportLang = is_array($input['report'] ?? null) ? ($input['report']['lang'] ?? null) : null;
        if (is_string($reportLang) && in_array($reportLang, Lang::SUPPORTED, true)) {
            $lang = Lang::from($reportLang);
        }

        if (!$this->rateLimiter->allow('audit-pdf', 25, 600)) {
            return FileResponse::text(429, $lang->pick('Trop de téléchargements rapprochés. Patientez un instant.', 'Too many rapid downloads. Please wait a moment.', 'Troppi download ravvicinati. Attendi un istante.'));
        }
        if (!is_array($input)) {
            return FileResponse::text(400, $lang->pick('Requête PDF invalide.', 'Invalid PDF request.', 'Richiesta PDF non valida.'));
        }
        $token = (string) ($input['csrf'] ?? $formCsrf);
        $expected = $this->session->get('pvs_audit_csrf');
        if (empty($expected) || !hash_equals((string) $expected, $token)) {
            return FileResponse::text(403, $lang->pick('Session expirée. Veuillez recharger la page d’audit.', 'Session expired. Please reload the audit page.', 'Sessione scaduta. Ricarica la pagina di audit.'));
        }
        $report = is_array($input['report'] ?? null) ? $input['report'] : null;
        $signature = is_scalar($input['sig'] ?? null) ? (string) $input['sig'] : '';
        if ($report === null || !$this->auditor->verify($report, $signature)) {
            return FileResponse::text(403, $lang->pick(
                'Signature du rapport invalide ou expirée. Veuillez relancer l’audit.',
                'Invalid or expired report signature. Please run the audit again.',
                'Firma del report non valida o scaduta. Riavvia l’audit.',
            ));
        }

        $binary = $this->auditor->pdf($report, [
            'name' => Text::short($input['name'] ?? '', 120),
            'company' => Text::short($input['company'] ?? '', 120),
            'email' => Text::short($input['email'] ?? '', 160),
        ]);
        $host = preg_replace('/[^a-z0-9\-]+/i', '-', (string) ($report['host'] ?? 'site')) ?: 'site';
        $ref = preg_replace('/[^A-Z0-9\-]+/', '', (string) ($report['ref'] ?? 'AUD')) ?: 'AUD';
        $filename = $lang->pick('Audit-Web-Prime-Vision-Solutions-', 'Web-Audit-Prime-Vision-Solutions-', 'Report-Audit-Web-Prime-Vision-Solutions-').$host.'-'.$ref.'.pdf';

        return FileResponse::pdf($binary, $filename);
    }
}
