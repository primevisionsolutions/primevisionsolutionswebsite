<?php

declare(strict_types=1);

namespace App\Contact;

use App\Http\Controller\Controller;
use App\Http\Request;
use App\Http\Response;
use App\Http\RouteMatch;
use App\Http\Session\Session;
use App\Infrastructure\Security\HumanVerification;
use App\Infrastructure\Security\RateLimiter;
use App\Support\Translator;
use App\View\PageResponder;

/**
 * Page « Demander un devis » (/contact) : affichage du formulaire, traitement de l'envoi, puis redirection
 * vers /contact?envoye=1 (POST/redirect/GET) où la confirmation est affichée une seule fois.
 *
 * Contrôles, dans l'ordre : jeton de session, champ piège, limitation par IP, saisie, anti-robot.
 */
final class ContactController implements Controller
{
    private const TOKEN = 't';
    private const CHALLENGE = 'ca';
    private const FLASH = 'ct_ok';

    public function __construct(
        private readonly QuoteRequestForm $form,
        private readonly QuoteRequestService $service,
        private readonly Session $session,
        private readonly RateLimiter $rateLimiter,
        private readonly HumanVerification $humanCheck,
        private readonly Translator $t,
        private readonly PageResponder $pages,
        private readonly string $siteEmail,
        private readonly string $basePath,
    ) {}

    public function __invoke(Request $request, RouteMatch $route): Response
    {
        $this->session->start();
        if (empty($this->session->get(self::TOKEN))) {
            $this->session->set(self::TOKEN, bin2hex(random_bytes(16)));
        }

        $values = $this->form->prefill($request);
        $errors = [];
        if ($request->isMethod('POST')) {
            $values = $this->form->submitted($request);
            [$errors, $redirect] = $this->handle($request, $values);
            if ($redirect !== null) {
                return $redirect;
            }
        }

        $confirmation = null;
        if (!empty($request->query['envoye']) && !empty($this->session->get(self::FLASH))) {
            $flash = $this->session->pull(self::FLASH);
            $confirmation = is_array($flash) ? $flash : null;
        }
        $sent = $confirmation !== null;

        [$qa, $qb] = [0, 0];
        if (!$sent && !$this->humanCheck->usesTurnstile()) { // nouvelle addition à chaque affichage
            [$qa, $qb] = $this->humanCheck->newChallenge(self::CHALLENGE);
        }

        $options = $this->form->options();

        return $this->pages->respond($request, $route, [
            'v' => $values,
            'err' => $errors,
            'ok' => $confirmation,
            'sent' => $sent,
            'qa' => $qa,
            'qb' => $qb,
            'csrfToken' => (string) $this->session->get(self::TOKEN),
            'htSfx' => $options->taxSuffix,
            'types' => $options->types,
            'budgets' => $options->budgets,
            'delais' => $options->delays,
        ]);
    }

    /**
     * @param array<string, string> $values
     *
     * @return array{0: array<string, string>, 1: ?Response} erreurs à afficher, ou redirection après succès
     */
    private function handle(Request $request, array $values): array
    {
        if (!hash_equals((string) $this->session->get(self::TOKEN), $request->post('t'))) {
            return [['form' => $this->t->get('ct.e.session', 'Votre session a expiré. Rechargez la page puis renvoyez le message.')], null];
        }
        if (!empty($request->post['website'])) { // champ invisible rempli : robot, ignoré silencieusement
            return [[], $this->confirm('', '', true)];
        }
        if (!$this->rateLimiter->allow('contact-form', 6, 600)) {
            return [['form' => $this->t->get('ct.e.rate', 'Trop de demandes envoyées récemment. Veuillez patienter quelques minutes avant de réessayer.')], null];
        }

        $errors = $this->form->validate($values, !empty($request->post['consent']));
        if (!$this->humanCheck->passes($request, self::CHALLENGE)) {
            $errors['captcha'] = $this->t->get('ct.e.captcha');
        }
        if ($errors !== []) {
            return [$errors, null];
        }

        $result = $this->service->submit($values);
        if ($result->status === QuoteSubmission::NOT_SAVED) {
            return [['form' => $this->t->get('ct.e.db', 'Votre demande n’a pas pu être enregistrée. Réessayez dans quelques instants ou écrivez-nous directement.').' ('.$this->siteEmail.')'], null];
        }
        if ($result->status === QuoteSubmission::NOT_SENT) {
            return [['form' => $this->t->get('ct.e.db', 'L’envoi a échoué. Écrivez-nous directement.').' ('.$this->siteEmail.')'], null];
        }

        $this->session->set(self::TOKEN, bin2hex(random_bytes(16)));

        return [[], $this->confirm($result->serviceLabel, $values['email'], $result->mailSent)];
    }

    /** Mémorise la confirmation et redirige vers /contact?envoye=1 (évite un second envoi en rechargeant). */
    private function confirm(string $service, string $email, bool $mailSent): Response
    {
        $this->session->set(self::FLASH, ['svc' => $service, 'email' => $email, 'mail' => $mailSent]);

        return new Response('', 303, ['Location' => $this->basePath.'/contact?envoye=1']);
    }
}
