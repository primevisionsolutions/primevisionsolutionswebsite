<?php

declare(strict_types=1);

namespace App\Lead\Controller\Site;

use App\Content\Contract\ContentReaderInterface;
use App\Core\Config\Config;
use App\Core\Http\RedirectResponse;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Log\Logger;
use App\Core\Security\RateLimiter;
use App\Core\Security\SafeUrl;
use App\Core\Session\Session;
use App\Core\View\ViewFactory;
use App\Lead\Contract\LeadRecorderInterface;
use App\Lead\Dto\ContactRequest;
use App\Lead\Enum\BudgetRange;
use App\Lead\Enum\Deadline;
use App\Lead\Enum\ProjectType;
use App\Lead\Form\ContactRequestForm;
use App\Lead\Service\ContactPrefill;
use App\Localization\Contract\LocaleProviderInterface;
use App\Shared\Security\ClientKey;
use App\Shared\Security\Honeypot;
use App\Shared\Security\HumanVerifierInterface;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;

/**
 * Affiche la page Contact et devis et traite son formulaire en trois étapes.
 */
final class ContactController
{
    private const string PATH = '/contact';
    private const string CONFIRMATION_KEY = 'contact_confirmation';
    private const int LAST_STEP = 2;

    /** Étape où se trouve chaque champ contrôlé. */
    private const array FIELD_STEPS = ['service' => 0, 'message' => 1, 'site' => 1];

    public function __construct(
        private readonly ContactRequestForm $form,
        private readonly ContactPrefill $prefill,
        private readonly LeadRecorderInterface $recorder,
        private readonly Honeypot $honeypot,
        private readonly HumanVerifierInterface $humanVerifier,
        private readonly RateLimiter $rateLimiter,
        private readonly ClientKey $clientKey,
        private readonly ContentReaderInterface $content,
        private readonly LocaleProviderInterface $locales,
        private readonly Session $session,
        private readonly ViewFactory $views,
        private readonly Config $config,
        private readonly Logger $logger,
    ) {
    }

    public function show(Request $request): Response
    {
        $confirmation = $request->query('envoye') !== null && $request->method() === 'GET'
            ? $this->session->consumeFlash(self::CONFIRMATION_KEY)
            : null;
        if (is_string($confirmation) && $confirmation !== '') {
            return $this->render($request, ContactRequestForm::emptyValues(), [], $confirmation, self::LAST_STEP);
        }

        return $this->render($request, $this->prefill->fromRequest($request));
    }

    public function submit(Request $request): Response
    {
        if ($this->honeypot->isTriggered($request)) {
            return $this->confirm($this->content->text('formulaires.confirmations.demande_simple'));
        }
        if (!$this->consumeLimits($request)) {
            return $this->refuse($request, 'trop_envois', 429);
        }
        if (!$this->humanVerifier->verify($request)) {
            return $this->refuse($request, 'verification', 422);
        }

        $result = $this->form->handle($request);
        $contactRequest = $result->data();
        if (!$contactRequest instanceof ContactRequest) {
            $step = self::FIELD_STEPS[array_key_first($result->errors())] ?? self::LAST_STEP;

            return $this->render($request, $result->old(), $result->errors(), '', $step, 422);
        }

        try {
            $receipt = $this->recorder->record($contactRequest->toLeadInput(
                new DateTimeImmutable('now', new DateTimeZone('UTC')),
                $this->locales->current(),
            ));
        } catch (Throwable $exception) {
            $this->logger->error('Échec d’enregistrement d’une demande de contact.', ['class' => $exception::class]);

            return $this->refuse($request, 'echec_envoi', 500);
        }

        return $this->confirm(str_replace(
            '{ref}',
            $receipt->reference,
            $this->content->text('formulaires.confirmations.demande_reference'),
        ));
    }

    private function consumeLimits(Request $request): bool
    {
        return $this->rateLimiter->consume('contact_session', $this->clientKey->fromSession($this->session->id(), 'contact'))
            && $this->rateLimiter->consume('contact_ip', $this->clientKey->fromIp($request->ip(), 'contact'));
    }

    /**
     * Garde le message en session, puis redirige pour qu'un rechargement ne renvoie pas la demande.
     */
    private function confirm(string $message): Response
    {
        $this->session->flash(self::CONFIRMATION_KEY, $message);

        return new RedirectResponse(self::PATH . '?envoye=1#demande', 303);
    }

    /**
     * Réaffiche les saisies avec un message général, sous le bouton d'envoi.
     */
    private function refuse(Request $request, string $errorKey, int $statusCode): Response
    {
        $message = $this->content->text('formulaires.erreurs.' . $errorKey);

        return $this->render($request, $this->form->read($request), [], $message, self::LAST_STEP, $statusCode);
    }

    /**
     * @param array<string, mixed> $values
     * @param array<string, string> $errors
     */
    private function render(
        Request $request,
        array $values,
        array $errors = [],
        string $status = '',
        int $step = 0,
        int $statusCode = 200,
    ): Response {
        $html = $this->views->create($request)->render('site/pages/contact/index', [
            'currentPath' => self::PATH,
            'title' => $this->content->text('contact.referencement.titre'),
            'description' => $this->content->text('contact.referencement.description'),
            'hasTurnstile' => true,
            'pageStyles' => ['styles/pages/contact.css'],
            'structuredData' => $this->buildStructuredData(),
            'values' => $values,
            'errors' => $errors,
            'status' => $status,
            'step' => $step,
            'serviceCodes' => ContactRequestForm::SERVICE_CODES,
            'types' => ProjectType::cases(),
            'budgets' => BudgetRange::cases(),
            'deadlines' => Deadline::cases(),
            'links' => [
                'quote' => $this->readLink('ouverture', 'cta_devis', '#demande'),
                'privacy' => $this->readLink('coordonnees', 'confidentialite', '/confidentialite'),
                'simulator' => $this->readLink('reflexion', 'cta_simulateur', '/simulateur'),
                'audit' => $this->readLink('reflexion', 'cta_audit', '/audit-gratuit'),
            ],
            'faqItems' => $this->content->items('contact.questions.liste'),
        ]);

        return Response::html($html, $statusCode);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildStructuredData(): array
    {
        $baseUrl = rtrim($this->config->string('url', 'http://localhost'), '/');
        $pageUrl = $baseUrl . self::PATH;

        return ['@context' => 'https://schema.org', '@graph' => [
            [
                '@type' => 'BreadcrumbList',
                '@id' => $pageUrl . '#breadcrumb',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => $this->content->text('contact.ouverture.fil_accueil'), 'item' => $baseUrl . '/'],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => $this->content->text('contact.ouverture.fil_courant'), 'item' => $pageUrl],
                ],
            ],
            [
                '@type' => 'ContactPage',
                '@id' => $pageUrl . '#page',
                'url' => $pageUrl,
                'name' => $this->content->text('contact.ouverture.titre'),
                'description' => $this->content->text('contact.referencement.description'),
                'breadcrumb' => ['@id' => $pageUrl . '#breadcrumb'],
            ],
        ]];
    }

    /** @return array{label: string, url: string} */
    private function readLink(string $section, string $field, string $fallbackUrl): array
    {
        $raw = $this->content->section('contact', $section)[$field] ?? null;
        $link = is_array($raw) ? $raw : [];

        return [
            'label' => trim((string) ($link['label'] ?? '')),
            'url' => SafeUrl::sanitize(is_string($link['url'] ?? null) ? $link['url'] : null, allowAnchor: true) ?? $fallbackUrl,
        ];
    }
}
