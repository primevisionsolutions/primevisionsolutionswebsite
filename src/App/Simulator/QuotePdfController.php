<?php

declare(strict_types=1);

namespace App\Simulator;

use App\Http\Controller\Controller;
use App\Http\FileResponse;
use App\Http\PayloadReader;
use App\Http\Request;
use App\Http\Response;
use App\Http\RouteMatch;
use App\Http\Session\Session;
use App\Infrastructure\Security\RateLimiter;
use App\Support\Clock;
use App\Support\Lang;
use App\Support\Text;
use Closure;

/**
 * Téléchargement du devis estimatif en PDF (/simulateur-pdf).
 */
final class QuotePdfController implements Controller
{
    private const MAX_BODY = 131072;

    /**
     * @param Closure(): string $pageLanguage
     */
    public function __construct(
        private readonly Estimator $estimator,
        private readonly Session $session,
        private readonly RateLimiter $rateLimiter,
        private readonly Clock $clock,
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

        [$input, $formCsrf] = PayloadReader::read($request, self::MAX_BODY, 20);
        if (!is_array($input)) {
            return FileResponse::text(400, $lang->pick('Requête invalide.', 'Invalid request.', 'Richiesta non valida.'));
        }
        $expected = $this->session->get('pvs_sim_csrf');
        if (empty($expected) || !hash_equals((string) $expected, (string) ($input['csrf'] ?? $formCsrf))) {
            return FileResponse::text(403, $lang->pick('Session expirée. Veuillez recharger la page du simulateur.', 'Session expired. Please reload the estimator page.', 'Sessione scaduta. Ricarica la pagina del simulatore.'));
        }

        // Anti-abus souple : 25 téléchargements par 10 minutes et par session, 35 par IP.
        $now = $this->clock->now()->getTimestamp();
        $history = $this->session->get('pvs_sim_pdfs', []);
        $downloads = array_values(array_filter(is_array($history) ? $history : [], static fn (mixed $t): bool => is_int($t) && $t > $now - 600));
        if (count($downloads) >= 25 || !$this->rateLimiter->allow('simulateur-pdf', 35, 600)) {
            return FileResponse::text(429, $lang->pick('Trop de téléchargements rapprochés. Patientez un instant.', 'Too many rapid downloads. Please wait a moment.', 'Troppi download ravvicinati. Attendi un istante.'));
        }
        $this->session->set('pvs_sim_pdfs', [...$downloads, $now]);

        $estimate = $this->estimator->estimate(is_array($input['config'] ?? null) ? $input['config'] : []);
        $rawRef = Text::line($input['ref'] ?? '');
        $ref = preg_match('/^EST-\d{8}-[A-Z0-9]{4}$/', $rawRef)
            ? $rawRef
            : 'EST-'.$this->clock->now()->format('Ymd').'-'.strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));

        $binary = $this->estimator->quotePdf($estimate, [
            'name' => Text::short($input['name'] ?? '', 120),
            'company' => Text::short($input['company'] ?? '', 120),
            'email' => Text::short($input['email'] ?? '', 160),
            'phone' => Text::short($input['phone'] ?? '', 50),
            'note' => Text::short($input['note'] ?? '', 240),
        ], $ref);
        $filename = $lang->pick('Devis-Estimatif-Prime-Vision-Solutions-', 'Budget-Estimate-Prime-Vision-Solutions-', 'Preventivo-Estimativo-Prime-Vision-Solutions-').$ref.'.pdf';

        return FileResponse::pdf($binary, $filename);
    }
}
