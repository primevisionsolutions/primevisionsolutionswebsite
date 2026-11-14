<?php

declare(strict_types=1);

namespace App\Newsletter;

use App\Http\Cache\PageCache;
use App\Http\Controller\Controller;
use App\Http\Request;
use App\Http\Response;
use App\Http\RouteMatch;
use App\Http\Session\Session;
use App\Infrastructure\Security\RateLimiter;
use App\Support\Lang;
use App\View\ViewRenderer;
use Closure;
use Throwable;

/**
 * Newsletter : jeton (GET ?a=csrf), inscription (POST, JSON ou formulaire), confirmation et désinscription
 * (GET ?a=confirm|unsub&t=…), puis page /newsletter.
 */
final class NewsletterController implements Controller
{
    private const BASE_HEADERS = ['X-Robots-Tag' => 'noindex, follow', 'Cache-Control' => 'no-store'];

    /**
     * @param Closure(): string $pageLanguage
     */
    public function __construct(
        private readonly NewsletterSubscriptions $subscriptions,
        private readonly Session $session,
        private readonly RateLimiter $rateLimiter,
        private readonly ViewRenderer $views,
        private readonly PageCache $cache,
        private readonly Closure $pageLanguage,
        private readonly string $siteEmail,
        private readonly string $basePath,
    ) {
    }

    public function __invoke(Request $request, RouteMatch $route): Response
    {
        $this->session->start();
        $lang = Lang::from(($this->pageLanguage)());
        $action = $request->query('a');

        if ($request->isMethod('GET') && $action === 'csrf') {
            $token = (string) ($this->session->get('nl_t') ?? bin2hex(random_bytes(16)));
            $this->session->set('nl_t', $token);

            return $this->json(['ok' => true, 'csrf' => $token], 200);
        }
        if ($request->isMethod('POST')) {
            return $this->subscribe($request, $lang);
        }

        return $this->page($request, $lang, $action, $request->query('t'));
    }

    private function subscribe(Request $request, Lang $lang): Response
    {
        $wantsJson = stripos($request->header('Accept'), 'application/json') !== false;
        $respond = fn (bool $ok, string $message, int $status = 200): Response => $wantsJson
            ? $this->json(['ok' => $ok, 'message' => $message], $status)
            : $this->flashAndRedirect($ok, $message);
        $field = static fn (string $key): string => trim($request->post($key));
        $thanks = $lang->pick(
            'Merci ! Si cette adresse est valide, vous allez recevoir un e-mail pour confirmer votre inscription. Pensez à vérifier vos courriers indésirables.',
            'Thank you! If this address is valid, we just sent you a confirmation email. Remember to check your spam folder.',
            'Grazie! Se l’indirizzo è valido, ti abbiamo appena inviato un’email di conferma. Ricorda di controllare anche la cartella spam.',
        );

        $expected = $this->session->get('nl_t');
        if (empty($expected) || !hash_equals((string) $expected, $field('t'))) {
            return $respond(false, $lang->pick(
                'Votre session a expiré. Rechargez la page puis réessayez.',
                'Your session has expired. Please reload the page and try again.',
                'La sessione è scaduta. Ricarica la pagina e riprova.',
            ), 403);
        }
        if ($field('website') !== '') {
            return $respond(true, $thanks);
        }

        $now = time();
        $history = $this->session->get('nl_hits', []);
        $hits = array_values(array_filter((array) $history, static fn (mixed $t): bool => is_int($t) && $t > $now - 3600));
        if (count($hits) >= 5 || !$this->rateLimiter->allow('newsletter-sub', 8, 3600)) {
            return $respond(false, $lang->pick('Trop de tentatives. Réessayez dans un moment.', 'Too many attempts. Please try again in a moment.', 'Troppi tentativi. Riprova tra qualche istante.'), 429);
        }

        $email = mb_strtolower($field('email'));
        if ($email === '' || mb_strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $respond(false, $lang->pick(
                'Indiquez une adresse e-mail valide, par exemple nom@entreprise.fr.',
                'Please enter a valid email address, e.g. name@company.com.',
                'Inserisci un indirizzo email valido, es. nome@azienda.it.',
            ), 422);
        }
        if ($field('consent') !== '1') {
            return $respond(false, $lang->pick('Cochez la case pour confirmer votre accord.', 'Please check the box to confirm your consent.', 'Spunta la casella per confermare il tuo consenso.'), 422);
        }
        if (!$this->subscriptions->isReady()) {
            return $respond(false, $lang->pick(
                'L’inscription n’est pas disponible pour le moment. Écrivez-nous à '.$this->siteEmail.'.',
                'Newsletter signup is temporarily unavailable. Feel free to email us at '.$this->siteEmail.'.',
                'L’iscrizione alla newsletter è temporaneamente non disponibile. Scrivici pure a '.$this->siteEmail.'.',
            ), 503);
        }

        $this->session->set('nl_hits', [...$hits, $now]);
        $source = in_array($field('src'), ['footer', 'page'], true) ? $field('src') : 'site';
        try {
            $result = $this->subscriptions->subscribe($email, $source, $lang);
        } catch (Throwable $e) {
            error_log('Newsletter : '.$e->getMessage());

            return $respond(false, $lang->pick('Une erreur est survenue. Réessayez dans quelques instants.', 'An error occurred. Please try again shortly.', 'Si è verificato un errore. Riprova tra pochi istanti.'), 500);
        }
        if ($result === NewsletterSubscriptions::MAIL_FAILED) {
            return $respond(false, $lang->pick(
                'L’e-mail de confirmation n’a pas pu être envoyé. Réessayez plus tard ou écrivez-nous à '.$this->siteEmail.'.',
                'Confirmation email could not be sent. Please try again later or write to '.$this->siteEmail.'.',
                'Impossibile inviare l’email di conferma. Riprova più tardi oppure scrivici a '.$this->siteEmail.'.',
            ), 500);
        }

        return $respond(true, $thanks);
    }

    private function page(Request $request, Lang $lang, string $action, string $token): Response
    {
        $view = [
            'nlLang' => ($this->pageLanguage)(),
            'h1' => t('nl.h1', 'La newsletter Prime Vision'),
            'lead' => t('nl.lead', 'Conseils web, e-commerce et IA pour votre entreprise : un ou deux e-mails par mois, sans spam.'),
            'state' => null,
            'showForm' => true,
        ];

        if ($action === 'confirm' || $action === 'unsub') {
            try {
                $done = $this->subscriptions->isReady()
                    && ($action === 'confirm' ? $this->subscriptions->confirm($token) : $this->subscriptions->unsubscribe($token));
            } catch (Throwable $e) {
                error_log('Newsletter : '.$e->getMessage());
                $done = false;
            }
            $view = [...$view, ...$this->actionOutcome($action, $done, $lang)];
        } elseif (!empty($this->session->get('nl_flash'))) {
            $view['state'] = $this->session->get('nl_flash');
            unset($_SESSION['nl_flash']);
        }

        foreach (self::BASE_HEADERS as $name => $value) {
            header($name.': '.$value);
        }
        $body = $this->views->render('pages/newsletter', $view);

        return $this->cache->store($request, 'newsletter', $body);
    }

    /** @return array{h1:string, state:array{0:bool, 1:string}, lead:string, showForm:bool} */
    private function actionOutcome(string $action, bool $done, Lang $lang): array
    {
        $mail = $this->siteEmail;
        if ($action === 'confirm') {
            return [
                'h1' => $done ? $lang->pick('Inscription confirmée', 'Subscription confirmed', 'Iscrizione confermata') : $lang->pick('Lien invalide ou expiré', 'Invalid or expired link', 'Link non valido o scaduto'),
                'state' => $done
                    ? [true, $lang->pick('Merci, votre adresse est confirmée. Vous recevrez nos prochains conseils par e-mail.', 'Thank you — your email address is confirmed! You will receive our upcoming practical guides by email.', 'Grazie, il tuo indirizzo email è stato confermato! Riceverai le nostre prossime guide pratiche via email.')]
                    : [false, $lang->pick('Ce lien n’est plus valable. Vous pouvez vous inscrire à nouveau ci-dessous.', 'This confirmation link is no longer valid. You can subscribe again below.', 'Questo link di conferma non è più valido. Puoi iscriverti nuovamente qui sotto.')],
                'lead' => '',
                'showForm' => !$done,
            ];
        }

        return [
            'h1' => $done ? $lang->pick('Vous êtes désinscrit', 'You have been unsubscribed', 'Disiscrizione completata') : $lang->pick('Lien invalide', 'Invalid link', 'Link non valido'),
            'state' => $done
                ? [true, $lang->pick('Votre adresse a bien été retirée de la newsletter. Vous ne recevrez plus nos e-mails.', 'Your email address has been removed from our newsletter. You will no longer receive emails from us.', 'Il tuo indirizzo email è stato rimosso dalla newsletter. Non riceverai più le nostre comunicazioni.')]
                : [false, $lang->pick('Ce lien de désinscription n’est pas valable. Écrivez-nous à '.$mail.' et nous nous en occupons.', 'This unsubscribe link is invalid. Write to '.$mail.' and we will remove your address promptly.', 'Questo link di disiscrizione non è valido. Scrivici a '.$mail.' e rimuoveremo subito il tuo indirizzo.')],
            'lead' => '',
            'showForm' => false,
        ];
    }

    /** @param array<string, mixed> $data */
    private function json(array $data, int $status): Response
    {
        return new Response((string) json_encode($data, JSON_UNESCAPED_UNICODE), $status, self::BASE_HEADERS + ['Content-Type' => 'application/json; charset=utf-8']);
    }

    private function flashAndRedirect(bool $ok, string $message): Response
    {
        $this->session->set('nl_flash', [$ok, $message]);

        return new Response('', 303, self::BASE_HEADERS + ['Location' => $this->basePath.'/newsletter']);
    }
}
