<?php
// Déclaration des services de l'application (injection de dépendances).
// $ctx contient les données préparées par src/bootstrap.php : catalogue localisé (services, tarifs, slugs,
// projects, faq), coordonnées (siteDefaults, siteCfg, social), langue (pvsLang) et configuration privée.

use App\Audit\AuditPdfController;
use App\Audit\AuditRunController;
use App\Audit\SiteAuditor;
use App\Careers\JobApplications;
use App\Careers\JobBoardController;
use App\Careers\JobOfferController;
use App\Careers\JobOffers;
use App\Chatbot\ChatbotAnswerController;
use App\Chatbot\KnowledgeBase;
use App\Contact\ContactController;
use App\Content\ArticleController;
use App\Content\CaseStudyController;
use App\Content\CmsPageController;
use App\Content\ContentLibrary;
use App\Content\PreviewAccess;
use App\Content\ServicePageController;
use App\Content\TeamMemberController;
use App\Contact\QuoteOptions;
use App\Contact\QuoteRequestForm;
use App\Contact\QuoteRequestService;
use App\Container\Container;
use App\Http\Cache\PageCache;
use App\Http\Controller\PageController;
use App\View\PageResponder;
use App\View\ViewRenderer;
use App\Http\Router;
use App\Http\Session\NativeSession;
use App\Http\Session\Session;
use App\Infrastructure\Mail\Mailer;
use App\Infrastructure\Mail\NativeMailer;
use App\Infrastructure\Security\CsrfTokens;
use App\Infrastructure\Security\FileRateLimiter;
use App\Infrastructure\Security\HumanVerification;
use App\Infrastructure\Security\RateLimiter;
use App\Leads\ContactRequestRepository;
use App\Leads\Form\AuditLeadForm;
use App\Leads\Form\ChatbotLeadForm;
use App\Leads\Form\SimulatorLeadForm;
use App\Leads\Form\WorkshopLeadForm;
use App\Leads\LeadController;
use App\Leads\LeadForm;
use App\Leads\LeadNotifier;
use App\Newsletter\NewsletterController;
use App\Newsletter\NewsletterSubscriptions;
use App\Seo\SitemapController;
use App\Seo\SitemapGenerator;
use App\Simulator\Estimator;
use App\Simulator\QuotePdfController;
use App\Support\Clock;
use App\Support\SystemClock;
use App\Support\Translator;

return static function (Container $c, array $ctx): void {
  // ---- Noyau HTTP
  $c->set(Router::class, static fn(): Router => new Router(require CONFIG_PATH.'/routes.php', $ctx['slugs'], PVS_BASE));
  $c->set(Session::class, static fn(): Session => new NativeSession(static fn() => pvs_session_start()));
  $c->set(PageCache::class, static fn(): PageCache => HttpCache::instance());

  // ---- Vues : données communes transmises explicitement à toutes les vues (plus de portée globale)
  $c->set(CsrfTokens::class, static fn(Container $c): CsrfTokens => new CsrfTokens($c->get(Session::class)));
  $c->set(ViewRenderer::class, static fn(Container $c): ViewRenderer => new ViewRenderer(VIEWS_PATH, $ctx + [
    'csrf' => $c->get(CsrfTokens::class), // jetons anti-CSRF des outils et widgets
  ]));
  $c->set(PageResponder::class, static fn(Container $c): PageResponder => new PageResponder(
    $c->get(PageCache::class),
    $c->get(ViewRenderer::class),
  ));
  $c->set(PageController::class, static fn(Container $c): PageController => new PageController($c->get(PageResponder::class)));

  // ---- Infrastructure
  $c->set(Clock::class, static fn(): Clock => new SystemClock());
  $c->set(RateLimiter::class, static fn(): RateLimiter => new FileRateLimiter());
  $c->set(Mailer::class, static fn(): Mailer => new NativeMailer());
  $c->set('mail.recipient', static fn(): string => defined('MAIL') && MAIL !== '' ? (string)MAIL : 'contact@primevisionsolutions.fr');
  $c->set('site.email', static fn(): string => (string)MAIL);
  $c->set('lang.current', static fn(): Closure => static fn(): string => pvs_current_lang());
  $c->set(Translator::class, static fn(): Translator => new Translator(static fn(string $key, ?string $fallback): string => t($key, $fallback)));
  $c->set(HumanVerification::class, static fn(Container $c): HumanVerification => new HumanVerification(
    $c->get(Session::class),
    TURNSTILE_SITE,
    static fn(string $token): bool => turnstile_verify($token),
  ));

  // ---- Demande de devis (/contact)
  $c->set(QuoteOptions::class, static fn(Container $c): QuoteOptions => QuoteOptions::fromTranslator($c->get(Translator::class)));
  $c->set(QuoteRequestForm::class, static fn(Container $c): QuoteRequestForm => new QuoteRequestForm(
    $c->get(QuoteOptions::class), $ctx['services'], $c->get(Translator::class),
  ));
  $c->set(QuoteRequestService::class, static fn(Container $c): QuoteRequestService => new QuoteRequestService(
    $c->get(ContactRequestRepository::class), $c->get(Mailer::class), $c->get(QuoteOptions::class), $ctx['services'], (string)MAIL,
  ));
  $c->set(ContactController::class, static fn(Container $c): ContactController => new ContactController(
    $c->get(QuoteRequestForm::class),
    $c->get(QuoteRequestService::class),
    $c->get(Session::class),
    $c->get(RateLimiter::class),
    $c->get(HumanVerification::class),
    $c->get(Translator::class),
    $c->get(PageResponder::class),
    (string)MAIL,
    PVS_BASE,
  ));

  // ---- Contenus éditoriaux (articles, pages libres, équipe, réalisations, services)
  $c->set(ContentLibrary::class, static fn(): ContentLibrary => new ContentLibrary(CONTENT_PATH.'/services-content.php'));
  $c->set(PreviewAccess::class, static fn(): PreviewAccess => new PreviewAccess(
    static fn(string $type, string $slug, string $token): bool => pvs_preview_token_ok($type, $slug, $token),
    static function (): ?array {
      require_once SRC_PATH.'/Admin/users.php';
      return pvs_public_admin();
    },
  ));
  foreach ([ArticleController::class, CmsPageController::class, TeamMemberController::class] as $contentController) {
    $c->set($contentController, static fn(Container $c) => new $contentController(
      $c->get(ContentLibrary::class), $c->get(PreviewAccess::class), $c->get(PageResponder::class), $c->get('lang.current'),
    ));
  }
  $c->set(CaseStudyController::class, static fn(Container $c): CaseStudyController => new CaseStudyController(
    $c->get(ContentLibrary::class), $c->get(PageResponder::class),
  ));
  $c->set(ServicePageController::class, static fn(Container $c): ServicePageController => new ServicePageController(
    $c->get(ContentLibrary::class), $c->get(PageResponder::class), $ctx['services'], $ctx['slugs'],
  ));

  // ---- Référencement : sitemap XML
  $c->set(SitemapGenerator::class, static fn(): SitemapGenerator => new SitemapGenerator(
    $ctx['slugs'],
    is_file(CONFIG_PATH.'/sitemap-dates.php') ? (array)(require CONFIG_PATH.'/sitemap-dates.php') : [],
    static function (): array {
      require_once SRC_PATH.'/Cms/careers.php';
      return [
        'blog' => blog_articles(),
        'reals' => real_public(),
        'jobs' => careers_offers_published('fr'),
        'pages' => cms_pages(),
        'authors' => pvs_authors_published('fr'),
      ];
    },
    static fn(): array => pvs_indexable_languages(),
    static fn(string $url, string $lang): string => pvs_canonical_for_lang($url, $lang),
  ));
  $c->set(SitemapController::class, static fn(Container $c): SitemapController => new SitemapController(
    $c->get(SitemapGenerator::class), $c->get(PageCache::class),
  ));

  // ---- Leads (formulaires de contact JSON)
  $c->set(ContactRequestRepository::class, static fn(): ContactRequestRepository => new ContactRequestRepository(
    static fn(): bool => cms_db_enabled(),
    static fn(): PDO => Database::connection(),
  ));
  $c->set(LeadNotifier::class, static fn(Container $c): LeadNotifier => new LeadNotifier($c->get(Mailer::class)));

  $leadController = static fn(Container $c, LeadForm $form): LeadController => new LeadController(
    $form,
    $c->get(Session::class),
    $c->get(RateLimiter::class),
    $c->get(Clock::class),
    static fn(int $maxBytes, int $maxDepth): ?array => Security::readJsonBody($maxBytes, $maxDepth),
    static fn(): string => pvs_current_lang(),
    $c->get('mail.recipient'),
  );
  $c->set('lead.chatbot', static fn(Container $c) => $leadController($c, new ChatbotLeadForm(
    $c->get(ContactRequestRepository::class), $c->get(LeadNotifier::class), $ctx['services'], $ctx['tarifs'],
  )));
  $c->set('lead.simulator', static fn(Container $c) => $leadController($c, new SimulatorLeadForm(
    $c->get(ContactRequestRepository::class), $c->get(LeadNotifier::class), $ctx['services'], $ctx['tarifs'], $ctx['slugs'],
    SRC_PATH.'/Cms/simulator.php',
  )));
  $c->set('lead.workshop', static fn(Container $c) => $leadController($c, new WorkshopLeadForm(
    $c->get(ContactRequestRepository::class), $c->get(LeadNotifier::class),
  )));
  $c->set('lead.audit', static fn(Container $c) => $leadController($c, new AuditLeadForm(
    $c->get(ContactRequestRepository::class), $c->get(LeadNotifier::class), SRC_PATH.'/Cms/site-audit.php',
  )));

  // ---- Carrières (offres et candidatures)
  $c->set(JobOffers::class, static fn(): JobOffers => new JobOffers(SRC_PATH.'/Cms/careers.php'));
  $c->set(JobApplications::class, static fn(): JobApplications => new JobApplications(SRC_PATH.'/Cms/careers.php'));
  $c->set(JobBoardController::class, static fn(Container $c): JobBoardController => new JobBoardController(
    $c->get(JobOffers::class), $c->get(PageResponder::class), $c->get('lang.current'),
  ));
  $c->set(JobOfferController::class, static fn(Container $c): JobOfferController => new JobOfferController(
    $c->get(JobOffers::class),
    $c->get(JobApplications::class),
    $c->get(Session::class),
    $c->get(RateLimiter::class),
    $c->get(HumanVerification::class),
    $c->get(PageResponder::class),
    static function (): ?array {
      require_once SRC_PATH.'/Admin/users.php';
      return pvs_public_admin();
    },
    $c->get('lang.current'),
    PVS_BASE,
  ));

  // ---- Newsletter
  $c->set(NewsletterSubscriptions::class, static function (): NewsletterSubscriptions {
    require_once SRC_PATH.'/Cms/newsletter.php';
    return nl_service();
  });
  $c->set(NewsletterController::class, static fn(Container $c): NewsletterController => new NewsletterController(
    $c->get(NewsletterSubscriptions::class),
    $c->get(Session::class),
    $c->get(RateLimiter::class),
    $c->get(ViewRenderer::class),
    $c->get(PageCache::class),
    $c->get('lang.current'),
    $c->get('site.email'),
    PVS_BASE,
  ));

  // ---- Assistant (chatbot)
  $c->set(KnowledgeBase::class, static fn(): KnowledgeBase => new KnowledgeBase(
    SRC_PATH.'/Cms/chatbot-rag.php', $ctx['services'], $ctx['slugs'], $ctx['tarifs'], $ctx['faq'],
  ));
  $c->set(ChatbotAnswerController::class, static fn(Container $c): ChatbotAnswerController => new ChatbotAnswerController(
    $c->get(KnowledgeBase::class),
    $c->get(Session::class),
    $c->get(RateLimiter::class),
    static fn(int $maxBytes, int $maxDepth): ?array => Security::readJsonBody($maxBytes, $maxDepth),
    $c->get('lang.current'),
    PVS_BASE,
  ));

  // ---- Audit gratuit (analyse et PDF)
  $c->set(SiteAuditor::class, static fn(): SiteAuditor => new SiteAuditor(
    SRC_PATH.'/Cms/site-audit.php',
    SRC_PATH.'/Cms/pdf-audit.php',
    // Catalogue dans la langue du rapport (corrige l'appel inversé de pvs_localized_catalog en v1).
    static function (string $lang) use ($ctx): array {
      if ($lang === pvs_current_lang() || !is_array($GLOBALS['__pvs_raw_catalog'] ?? null)) {
        return ['services' => $ctx['services'], 'tarifs' => $ctx['tarifs'], 'slugs' => $ctx['slugs']];
      }
      $cat = pvs_localized_catalog($GLOBALS['__pvs_raw_catalog'], $lang);
      return ['services' => $cat['services'], 'tarifs' => $cat['tarifs'], 'slugs' => $ctx['slugs']];
    },
  ));
  $c->set(AuditRunController::class, static fn(Container $c): AuditRunController => new AuditRunController(
    $c->get(SiteAuditor::class),
    $c->get(Session::class),
    static fn(int $maxBytes, int $maxDepth): ?array => Security::readJsonBody($maxBytes, $maxDepth),
    $c->get('lang.current'),
  ));
  $c->set(AuditPdfController::class, static fn(Container $c): AuditPdfController => new AuditPdfController(
    $c->get(SiteAuditor::class), $c->get(Session::class), $c->get(RateLimiter::class), $c->get('lang.current'),
  ));

  // ---- Simulateur de budget (devis PDF)
  $c->set(Estimator::class, static fn(): Estimator => new Estimator(
    SRC_PATH.'/Cms/simulator.php',
    SRC_PATH.'/Cms/pdf-quote.php',
    $ctx['services'], $ctx['tarifs'], $ctx['slugs'],
    [
      'name' => defined('SITE') ? SITE : 'Prime Vision Solutions',
      'street' => defined('ADDR_STREET') ? ADDR_STREET : '25 rue de Ponthieu',
      'city' => defined('ADDR_CITY') ? ADDR_CITY : '75008 Paris, France',
      'email' => defined('MAIL') ? MAIL : 'contact@primevisionsolutions.fr',
      'phone' => defined('PHONE') ? PHONE : '',
      'logo_path' => PUBLIC_PATH.'/assets/img/logo-full-dark.png',
    ],
  ));
  $c->set(QuotePdfController::class, static fn(Container $c): QuotePdfController => new QuotePdfController(
    $c->get(Estimator::class), $c->get(Session::class), $c->get(RateLimiter::class), $c->get(Clock::class), $c->get('lang.current'),
  ));
};
