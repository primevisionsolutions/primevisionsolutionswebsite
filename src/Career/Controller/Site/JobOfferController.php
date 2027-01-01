<?php

declare(strict_types=1);

namespace App\Career\Controller\Site;

use App\Career\Dto\ApplicationInput;
use App\Career\Dto\JobOfferView;
use App\Career\Entity\JobOffer;
use App\Career\Enum\JobOfferStatus;
use App\Career\Form\ApplicationForm;
use App\Career\Repository\JobOfferRepository;
use App\Career\Service\ApplicationRecorder;
use App\Career\Service\JobOfferViewFactory;
use App\Content\Contract\ContentReaderInterface;
use App\Core\Config\Config;
use App\Core\Http\HttpException;
use App\Core\Http\RedirectResponse;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Log\Logger;
use App\Core\Security\HtmlSanitizer;
use App\Core\Security\RateLimiter;
use App\Core\Session\Session;
use App\Core\View\ViewFactory;
use App\Localization\Contract\LocaleProviderInterface;
use App\Settings\Contract\SettingsInterface;
use App\Settings\Enum\SettingKey;
use App\Shared\Security\ClientKey;
use App\Shared\Security\Honeypot;
use App\Shared\Security\HumanVerifierInterface;
use Throwable;

/**
 * Affiche la fiche publique d'une offre d'emploi (ou son aperçu connecté) et traite les candidatures.
 */
final class JobOfferController
{
    private const string FLASH_KEY = 'career_apply_confirmation';

    public function __construct(
        private readonly JobOfferRepository $offers,
        private readonly JobOfferViewFactory $factory,
        private readonly ApplicationForm $form,
        private readonly ApplicationRecorder $recorder,
        private readonly Honeypot $honeypot,
        private readonly HumanVerifierInterface $humanVerifier,
        private readonly RateLimiter $rateLimiter,
        private readonly ClientKey $clientKey,
        private readonly ContentReaderInterface $content,
        private readonly SettingsInterface $settings,
        private readonly LocaleProviderInterface $locales,
        private readonly HtmlSanitizer $sanitizer,
        private readonly Session $session,
        private readonly ViewFactory $views,
        private readonly Config $config,
        private readonly Logger $logger,
    ) {
    }

    /** @param array<string, string> $params */
    public function show(Request $request, array $params): Response
    {
        $slug = (string) ($params['slug'] ?? '');
        $locale = $this->locales->current();
        $result = $this->factory->resolveForGet($slug, $locale);
        if ($result === 'closed') {
            return new RedirectResponse('/carrieres', 302);
        }

        $confirmation = $request->query('envoye') !== null && $request->method() === 'GET'
            ? $this->session->consumeFlash(self::FLASH_KEY)
            : null;
        $status = is_string($confirmation) && $confirmation !== '' ? $confirmation : '';

        return $this->render($request, $result, $locale, ApplicationForm::emptyValues(), [], $status, 200);
    }

    /** @param array<string, string> $params */
    public function apply(Request $request, array $params): Response
    {
        $slug = (string) ($params['slug'] ?? '');
        $locale = $this->locales->current();
        $offer = $this->offers->findBySlug($slug);
        if ($offer === null) {
            throw new HttpException(404, 'Offre introuvable.');
        }
        if ($offer->status === JobOfferStatus::Closed) {
            return new RedirectResponse('/carrieres', 303);
        }
        if (!$this->factory->isOnline($offer)) {
            throw new HttpException(404, 'Offre introuvable.');
        }
        if ($this->honeypot->isTriggered($request)) {
            return $this->confirm($slug, $this->content->text('formulaires.confirmations.demande_simple', $locale));
        }
        $view = $this->factory->resolveForGet($slug, $locale);
        if (!$view instanceof JobOfferView) {
            return new RedirectResponse('/carrieres', 303);
        }

        return $this->processApplication($request, $offer, $view, $slug, $locale);
    }

    private function processApplication(Request $request, JobOffer $offer, JobOfferView $view, string $slug, string $locale): Response
    {
        if (!$this->consumeLimits($request)) {
            return $this->refuse($request, $view, $locale, 'trop_envois', 429);
        }
        if (!$this->humanVerifier->verify($request)) {
            return $this->refuse($request, $view, $locale, 'verification', 422);
        }
        $formResult = $this->form->handle($request);
        $input = $formResult->data();
        if (!$input instanceof ApplicationInput) {
            return $this->render($request, $view, $locale, $formResult->old(), $formResult->errors(), '', 422);
        }
        try {
            $reference = $this->recorder->record($offer, $view->titlePlain, $input);
        } catch (Throwable $exception) {
            $this->logger->error('Échec d’enregistrement d’une candidature.', ['offer_id' => $offer->id, 'class' => $exception::class]);

            return $this->refuse($request, $view, $locale, 'echec_envoi', 500);
        }

        return $this->confirm($slug, str_replace('{ref}', $reference, $this->content->text('formulaires.confirmations.candidature_reference', $locale)));
    }

    private function consumeLimits(Request $request): bool
    {
        return $this->rateLimiter->consume('career_apply_session', $this->clientKey->fromSession($this->session->id(), 'career_apply'))
            && $this->rateLimiter->consume('career_apply_ip', $this->clientKey->fromIp($request->ip(), 'career_apply'));
    }

    private function confirm(string $slug, string $message): Response
    {
        $this->session->flash(self::FLASH_KEY, $message);

        return new RedirectResponse('/carrieres/' . $slug . '?envoye=1#postuler', 303);
    }

    private function refuse(Request $request, JobOfferView $offer, string $locale, string $errorKey, int $code): Response
    {
        return $this->render($request, $offer, $locale, $this->form->read($request), [], $this->content->text('formulaires.erreurs.' . $errorKey, $locale), $code);
    }

    /**
     * @param array<string, mixed> $values
     * @param array<string, string> $errors
     */
    private function render(Request $request, JobOfferView $offer, string $locale, array $values, array $errors, string $status, int $statusCode): Response
    {
        $title = $offer->seoTitle !== null ? $offer->seoTitle : $offer->titlePlain . ' – Prime Vision Solutions';
        $html = $this->views->create($request)->render('site/pages/job-offer/show', [
            'currentPath' => $offer->url,
            'title' => $title,
            'description' => $offer->summary,
            'isIndexable' => $offer->isIndexable && !$offer->isPreview,
            'hasTurnstile' => true,
            'pageStyles' => ['styles/pages/service.css', 'styles/pages/article.css', 'styles/pages/careers.css', 'styles/pages/job-offer.css'],
            'structuredData' => $offer->isPreview ? [] : $this->buildStructuredData($offer, $locale),
            'offer' => $offer,
            'values' => $values,
            'errors' => $errors,
            'status' => $status,
        ]);

        $response = Response::html($html, $statusCode);

        return $offer->isPreview ? $response->withHeader('Cache-Control', 'private, no-store') : $response;
    }

    /** @return array<string, mixed> */
    private function buildStructuredData(JobOfferView $offer, string $locale): array
    {
        $baseUrl = rtrim($this->config->string('url', 'http://localhost'), '/');
        $pageUrl = $baseUrl . $offer->url;
        $posting = [
            '@type' => 'JobPosting', '@id' => $pageUrl . '#job', 'title' => $offer->titlePlain,
            'description' => $this->buildPostingDescription($offer, $locale),
            'hiringOrganization' => ['@type' => 'Organization', 'name' => 'Prime Vision Solutions', 'sameAs' => $baseUrl . '/'],
            'jobLocation' => ['@type' => 'Place', 'address' => $this->buildPostalAddress()],
        ];
        if ($offer->publishedAtIso !== '') {
            $posting['datePosted'] = $offer->publishedAtIso;
        }
        if ($offer->reference !== '') {
            $posting['identifier'] = ['@type' => 'PropertyValue', 'name' => 'Prime Vision Solutions', 'value' => $offer->reference];
        }
        if (($employmentType = $this->mapEmploymentType($offer->contractType)) !== null) {
            $posting['employmentType'] = $employmentType;
        }
        $breadcrumb = [
            '@type' => 'BreadcrumbList', '@id' => $pageUrl . '#breadcrumb',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => $this->content->text('carrieres.ouverture.fil_accueil', $locale), 'item' => $baseUrl . '/'],
                ['@type' => 'ListItem', 'position' => 2, 'name' => $this->content->text('carrieres.ouverture.fil_courant', $locale), 'item' => $baseUrl . '/carrieres'],
                ['@type' => 'ListItem', 'position' => 3, 'name' => $offer->department !== '' ? $offer->department : $offer->titlePlain, 'item' => $pageUrl],
            ],
        ];

        return ['@context' => 'https://schema.org', '@graph' => [$breadcrumb, $posting]];
    }

    private function buildPostingDescription(JobOfferView $offer, string $locale): string
    {
        $parts = [];
        if ($offer->descriptionHtml !== '') {
            $parts[] = $offer->descriptionHtml;
        }
        if ($offer->missions !== []) {
            $items = array_map(static fn (string $m): string => '<li>' . htmlspecialchars($m, ENT_QUOTES, 'UTF-8') . '</li>', $offer->missions);
            $parts[] = '<h2>' . htmlspecialchars($this->content->text('offre.corps.missions', $locale), ENT_QUOTES, 'UTF-8') . '</h2><ul>' . implode('', $items) . '</ul>';
        }
        if ($offer->profile !== []) {
            $items = array_map(static fn (string $p): string => '<li>' . htmlspecialchars($p, ENT_QUOTES, 'UTF-8') . '</li>', $offer->profile);
            $parts[] = '<h2>' . htmlspecialchars($this->content->text('offre.corps.profil', $locale), ENT_QUOTES, 'UTF-8') . '</h2><ul>' . implode('', $items) . '</ul>';
        }

        return $this->sanitizer->sanitize(implode('', $parts));
    }

    /** @return array<string, string> */
    private function buildPostalAddress(): array
    {
        $street = trim((string) $this->settings->get(SettingKey::ContactStreet));
        $cityLine = trim((string) $this->settings->get(SettingKey::ContactCity));
        $postalCode = '';
        $locality = $cityLine;
        if (preg_match('/^(\d{5})\s+(.+)$/u', $cityLine, $matches) === 1) {
            $postalCode = $matches[1];
            $locality = trim($matches[2]);
        }

        return array_filter(['@type' => 'PostalAddress', 'streetAddress' => $street, 'postalCode' => $postalCode, 'addressLocality' => $locality, 'addressCountry' => 'FR'], static fn (string $v): bool => $v !== '');
    }

    private function mapEmploymentType(string $contractType): ?string
    {
        return match (mb_strtolower(trim($contractType), 'UTF-8')) {
            'cdi' => 'FULL_TIME', 'cdd' => 'TEMPORARY', 'stage' => 'INTERN', default => null,
        };
    }
}
