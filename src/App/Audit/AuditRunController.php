<?php

declare(strict_types=1);

namespace App\Audit;

use App\Http\Controller\Controller;
use App\Http\Request;
use App\Http\Response;
use App\Http\RouteMatch;
use App\Http\Session\Session;
use App\Support\Lang;
use Closure;

/**
 * Lance l'audit d'une adresse web (/audit-run, POST JSON) et renvoie le rapport signé.
 */
final class AuditRunController implements Controller
{
    private const HEADERS = [
        'Content-Type' => 'application/json; charset=utf-8',
        'Cache-Control' => 'no-store, max-age=0',
        'X-Content-Type-Options' => 'nosniff',
        'X-Robots-Tag' => 'noindex, nofollow',
    ];

    /**
     * @param Closure(int, int): ?array<string, mixed> $readJsonBody
     * @param Closure(): string                         $pageLanguage
     */
    public function __construct(
        private readonly SiteAuditor $auditor,
        private readonly Session $session,
        private readonly Closure $readJsonBody,
        private readonly Closure $pageLanguage,
    ) {
    }

    public function __invoke(Request $request, RouteMatch $route): Response
    {
        $this->session->start();
        $pageLang = Lang::from(($this->pageLanguage)());

        if (!$request->isMethod('POST')) {
            return $this->reply(405, ['ok' => false, 'message' => $pageLang->pick('Méthode non autorisée.', 'Method not allowed.', 'Metodo non consentito.')]);
        }
        $input = ($this->readJsonBody)(8192, 20);
        if (!is_array($input)) {
            return $this->reply(400, ['ok' => false, 'message' => $pageLang->pick('Requête d’audit invalide.', 'Invalid audit request.', 'Richiesta di audit non valida.')]);
        }
        $requested = $input['lang'] ?? null;
        $lang = is_string($requested) && in_array($requested, Lang::SUPPORTED, true) ? Lang::from($requested) : $pageLang;

        $expected = $this->session->get('pvs_audit_csrf');
        if (empty($expected) || !hash_equals((string) $expected, (string) ($input['csrf'] ?? ''))) {
            return $this->reply(403, ['ok' => false, 'message' => $lang->pick(
                'Votre session a expiré. Rechargez la page puis relancez l’analyse.',
                'Your session has expired. Reload the page and run the scan again.',
                'La sessione è scaduta. Ricarica la pagina e riavvia l’analisi.',
            )]);
        }

        $url = trim(is_scalar($input['url'] ?? null) ? (string) $input['url'] : '');
        if (mb_strlen($url, 'UTF-8') > 400) {
            return $this->reply(422, ['ok' => false, 'message' => $lang->pick('Adresse web trop longue.', 'URL is too long.', 'Indirizzo web troppo lungo.')]);
        }
        $normalized = $this->auditor->normalizeUrl($url, $lang->code);
        if (!$normalized['ok']) {
            return $this->reply(422, ['ok' => false, 'message' => (string) ($normalized['error'] ?? '')]);
        }
        if (!$this->auditor->allowScan($request->clientIp())) {
            return $this->reply(429, ['ok' => false, 'message' => $lang->pick(
                'Vous avez lancé beaucoup d’analyses consécutives. Patientez quelques instants avant de continuer.',
                'You have run many consecutive scans. Please wait a moment before continuing.',
                'Hai avviato molte analisi consecutive. Attendi qualche istante prima di continuare.',
            )]);
        }

        $result = $this->auditor->analyze($url, $lang->code);
        if (!$result['ok']) {
            return $this->reply(422, ['ok' => false, 'message' => (string) ($result['error'] ?? $lang->pick(
                'Analyse impossible sur cette adresse.',
                'Unable to audit this URL.',
                'Impossibile analizzare questo indirizzo.',
            ))]);
        }

        return $this->reply(200, [
            'ok' => true,
            'report' => $result['report'] ?? [],
            'sig' => $result['sig'] ?? '',
            'cached' => !empty($result['cached']),
        ]);
    }

    /** @param array<string, mixed> $data */
    private function reply(int $status, array $data): Response
    {
        return new Response((string) json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $status, self::HEADERS);
    }
}
