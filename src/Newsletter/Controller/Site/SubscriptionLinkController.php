<?php

declare(strict_types=1);

namespace App\Newsletter\Controller\Site;

use App\Content\Contract\ContentReaderInterface;
use App\Core\Http\RedirectResponse;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Security\SafeUrl;
use App\Core\Session\Session;
use App\Core\View\ViewFactory;
use App\Newsletter\Enum\LinkPageState;
use App\Newsletter\Service\SubscriptionLinkService;

/**
 * Affiche la page des liens reçus par e-mail. Rien n'est enregistré à l'ouverture du lien,
 * seulement par le bouton : un antivirus qui visite l'adresse ne valide donc rien.
 */
final class SubscriptionLinkController
{
    private const string PATH = '/newsletter';

    private const string RESULT_KEY = 'newsletter_link_result';

    public function __construct(
        private readonly SubscriptionLinkService $links,
        private readonly ContentReaderInterface $content,
        private readonly ViewFactory $views,
        private readonly Session $session,
    ) {
    }

    public function show(Request $request): Response
    {
        $token = $this->readToken($request->query('t'));
        $state = $this->resolveState($request, $token);
        $texts = $this->content->section('newsletter', $state->value);
        $formPath = $state->formPath();
        $button = is_array($texts['bouton'] ?? null) ? $texts['bouton'] : [];

        $html = $this->views->create($request)->render('site/pages/text/message', [
            'currentPath' => self::PATH,
            'title' => $this->content->text('newsletter.referencement.titre'),
            'heading' => (string) ($texts['titre'] ?? ''),
            'text' => (string) ($texts['texte'] ?? ''),
            'confirm' => $formPath === null ? null : [
                'url' => $formPath,
                'form' => 'newsletter_link',
                'token' => $token,
                'label' => (string) ($texts['valider'] ?? ''),
            ],
            'action' => $formPath !== null ? null : [
                'label' => trim((string) ($button['label'] ?? '')),
                'url' => SafeUrl::sanitize(is_string($button['url'] ?? null) ? $button['url'] : null, allowAnchor: true) ?? '/',
            ],
        ]);

        return Response::html($html)->withHeader('Cache-Control', 'private, no-store');
    }

    public function confirm(Request $request): Response
    {
        $done = $this->links->confirm($this->readToken($request->post('t')));

        return $this->redirectWith($done ? LinkPageState::Confirmed : LinkPageState::Expired);
    }

    public function unsubscribe(Request $request): Response
    {
        $done = $this->links->unsubscribe($this->readToken($request->post('t')));

        return $this->redirectWith($done ? LinkPageState::Unsubscribed : LinkPageState::Expired);
    }

    private function resolveState(Request $request, string $token): LinkPageState
    {
        $requested = match ($request->query('a')) {
            'confirm' => LinkPageState::Confirm,
            'unsub' => LinkPageState::Unsubscribe,
            default => null,
        };
        if ($requested !== null) {
            return $this->links->isUsable($token) ? $requested : LinkPageState::Expired;
        }

        return LinkPageState::tryFrom((string) $this->session->consumeFlash(self::RESULT_KEY, '')) ?? LinkPageState::Invitation;
    }

    private function redirectWith(LinkPageState $result): Response
    {
        $this->session->flash(self::RESULT_KEY, $result->value);

        return new RedirectResponse(self::PATH, 303);
    }

    private function readToken(mixed $raw): string
    {
        return is_string($raw) ? trim($raw) : '';
    }
}
