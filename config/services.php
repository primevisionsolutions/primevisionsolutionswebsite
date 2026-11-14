<?php
// Déclaration des services de l'application (injection de dépendances).
// $ctx contient les données préparées par src/bootstrap.php : catalogue localisé (services, tarifs, slugs,
// projects, faq), coordonnées (siteDefaults, siteCfg, social), langue (pvsLang) et configuration privée.

use App\Chatbot\ChatbotAnswerController;
use App\Chatbot\KnowledgeBase;
use App\Container\Container;
use App\Http\Cache\PageCache;
use App\Http\Controller\PageController;
use App\View\ViewRenderer;
use App\Http\Router;
use App\Http\Session\NativeSession;
use App\Http\Session\Session;
use App\Infrastructure\Mail\Mailer;
use App\Infrastructure\Mail\NativeMailer;
use App\Infrastructure\Security\FileRateLimiter;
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
use App\Support\Clock;
use App\Support\SystemClock;

return static function (Container $c, array $ctx): void {
  // ---- Noyau HTTP
  $c->set(Router::class, static fn(): Router => new Router(require CONFIG_PATH.'/routes.php', $ctx['slugs'], PVS_BASE));
  $c->set(Session::class, static fn(): Session => new NativeSession(static fn() => pvs_session_start()));
  $c->set(PageCache::class, static fn(): PageCache => HttpCache::instance());

  // ---- Vues : données communes transmises explicitement à toutes les vues (plus de portée globale)
  $c->set(ViewRenderer::class, static fn(): ViewRenderer => new ViewRenderer(VIEWS_PATH, $ctx));
  $c->set(PageController::class, static fn(Container $c): PageController => new PageController(
    $c->get(PageCache::class),
    $c->get(ViewRenderer::class),
  ));

  // ---- Infrastructure
  $c->set(Clock::class, static fn(): Clock => new SystemClock());
  $c->set(RateLimiter::class, static fn(): RateLimiter => new FileRateLimiter());
  $c->set(Mailer::class, static fn(): Mailer => new NativeMailer());
  $c->set('mail.recipient', static fn(): string => defined('MAIL') && MAIL !== '' ? (string)MAIL : 'contact@primevisionsolutions.fr');
  $c->set('site.email', static fn(): string => (string)MAIL);
  $c->set('lang.current', static fn(): Closure => static fn(): string => pvs_current_lang());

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
};
