<?php

declare(strict_types=1);

namespace App\Careers;

use App\Http\Controller\Controller;
use App\Http\Request;
use App\Http\Response;
use App\Http\RouteMatch;
use App\Http\Session\Session;
use App\Infrastructure\Security\HumanVerification;
use App\Infrastructure\Security\RateLimiter;
use App\Support\Lang;
use App\View\PageResponder;
use Closure;

/**
 * Fiche d'une offre d'emploi (/carrieres/<slug>) et dépôt de candidature avec CV.
 *
 * Après un envoi réussi : redirection vers /carrieres/<slug>?candidature=1#postuler (POST/redirect/GET),
 * où le récapitulatif est affiché une seule fois. Un administrateur connecté peut prévisualiser un brouillon.
 */
final class JobOfferController implements Controller
{
    private const TOKEN = 'car_csrf';
    private const CHALLENGE = 'car_ca';
    private const FLASH = 'car_ok';

    /**
     * @param Closure(): ?array<string, mixed> $publicAdmin administrateur connecté qui visite le site, s'il y en a un
     * @param Closure(): string                $pageLanguage
     */
    public function __construct(
        private readonly JobOffers $offers,
        private readonly JobApplications $applications,
        private readonly Session $session,
        private readonly RateLimiter $rateLimiter,
        private readonly HumanVerification $humanCheck,
        private readonly PageResponder $pages,
        private readonly Closure $publicAdmin,
        private readonly Closure $pageLanguage,
        private readonly string $basePath,
    ) {}

    public function __invoke(Request $request, RouteMatch $route): Response
    {
        $this->session->start();
        if (empty($this->session->get(self::TOKEN))) {
            $this->session->set(self::TOKEN, bin2hex(random_bytes(16)));
        }

        $curLang = ($this->pageLanguage)();
        $slug = $this->offers->cleanSlug($route->params['j'] ?? $request->query('j'));
        $canPreviewDraft = !empty(($this->publicAdmin)());
        $offer = $slug !== '' ? $this->offers->find($slug, !$canPreviewDraft, $curLang) : null;
        if (!$offer || (!$canPreviewDraft && ($offer['status'] ?? '') !== 'published')) {
            return $this->pages->respond($request, $route, [], 'pages/404');
        }
        $offerFr = $this->offers->findReference((string) $offer['slug']) ?? $offer;

        $messages = ApplicationForm::messages(Lang::from($curLang));
        $values = ApplicationForm::EMPTY;
        $errors = [];
        if ($request->isMethod('POST')) {
            $values = ApplicationForm::submitted($request);
            [$errors, $redirect] = $this->apply($request, $values, $offer, $offerFr, $messages, $curLang);
            if ($redirect !== null) {
                return $redirect;
            }
        }

        $okData = null;
        if (isset($request->query['candidature']) && !empty($this->session->get(self::FLASH)) && is_array($this->session->get(self::FLASH))) {
            $okData = $this->session->pull(self::FLASH);
        }

        [$capA, $capB] = [0, 0];
        if (!$this->humanCheck->usesTurnstile() && !$okData) {
            [$capA, $capB] = $this->humanCheck->newChallenge(self::CHALLENGE, 2, 8, 1, 7);
        }

        return $this->pages->respond($request, $route, [
            'curLang' => $curLang,
            'offer' => $offer,
            'offerFr' => $offerFr,
            'v' => $values,
            'err' => $errors,
            'okData' => $okData,
            'msgErr' => $messages,
            'capA' => $capA,
            'capB' => $capB,
            'csrfToken' => (string) $this->session->get(self::TOKEN),
            'consentChecked' => !empty($request->post['consent']),
        ]);
    }

    /**
     * @param array<string, string> $v
     * @param array<string, mixed>  $offer   offre affichée (langue de la page)
     * @param array<string, mixed>  $offerFr offre de référence (français)
     * @param array<string, string> $messages
     *
     * @return array{0: array<string, string>, 1: ?Response} erreurs à afficher, ou redirection après succès
     */
    private function apply(Request $request, array $v, array $offer, array $offerFr, array $messages, string $curLang): array
    {
        if (!hash_equals((string) $this->session->get(self::TOKEN), $request->post('csrf'))) {
            return [['form' => $messages['session']], null];
        }
        if (!empty($request->post['website'])) { // champ invisible rempli : robot, réponse silencieuse
            return [[], $this->confirm($offer, ['ref' => 'CAND-OK', 'email' => $v['email'], 'job' => $offer['title']])];
        }
        if (($offerFr['status'] ?? 'published') === 'closed') {
            return [['form' => $messages['closed']], null];
        }
        if (!$this->rateLimiter->allow('career-apply', 6, 900)) {
            return [['form' => $messages['rate']], null];
        }

        $errors = ApplicationForm::validate($v, !empty($request->post['consent']), $messages);
        if (!$this->humanCheck->passes($request, self::CHALLENGE)) {
            $errors['captcha'] = $messages['captcha'];
        }
        $cv = $this->applications->checkCv($request->file('cv'));
        if (empty($cv['ok'])) {
            $code = is_string($cv['error'] ?? null) ? $cv['error'] : 'upload';
            $errors['cv'] = $messages['cv_'.$code] ?? $messages['cv_upload'];
        }
        if ($errors !== []) {
            return [$errors, null];
        }

        $storedCv = $this->applications->storeCv($cv);
        if ($storedCv === null) {
            return [['cv' => $messages['cv_upload']], null];
        }
        $created = $this->applications->submit([
            'civility' => $v['civility'],
            'last_name' => $v['last_name'],
            'first_name' => $v['first_name'],
            'phone' => $v['phone'],
            'email' => $v['email'],
            'message' => $v['message'],
            'cv_original_name' => $cv['orig_name'] ?? '',
            'cv_stored_name' => $storedCv,
            'cv_mime' => $cv['mime'] ?? '',
            'cv_size' => $cv['size'] ?? 0,
            'lang_code' => $curLang,
        ], array_merge($offerFr, ['title' => $offer['title']]));
        if (!$created) {
            $this->applications->discardCv($storedCv);

            return [['form' => $messages['save']], null];
        }

        $civility = (string) ($created['civility'] ?? '');

        return [[], $this->confirm($offer, [
            'ref' => $created['reference'] ?? '',
            'email' => $created['email'] ?? '',
            'job' => $offer['title'],
            'name' => trim(($civility !== '' ? $civility.' ' : '').(string) ($created['first_name'] ?? '').' '.(string) ($created['last_name'] ?? '')),
        ])];
    }

    /**
     * Mémorise le récapitulatif puis redirige vers la fiche (évite un second envoi en rechargeant).
     *
     * @param array<string, mixed> $offer
     * @param array<string, mixed> $summary
     */
    private function confirm(array $offer, array $summary): Response
    {
        $this->session->set(self::FLASH, $summary);

        return new Response('', 303, ['Location' => $this->basePath.'/carrieres/'.(string) $offer['slug'].'?candidature=1#postuler']);
    }
}
