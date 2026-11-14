<?php
// Pages dotées d'un contrôleur dédié : nom de page (voir config/routes.php) => service du conteneur.
// Une page absente de cette liste est affichée par App\Http\Controller\PageController (vue resources/views/pages/<page>.php).
return [
  'chatbot-lead'    => 'lead.chatbot',
  'simulateur-lead' => 'lead.simulator',
  'atelier-lead'    => 'lead.workshop',
  'audit-lead'      => 'lead.audit',
  'newsletter'      => App\Newsletter\NewsletterController::class,
  'chatbot-ask'     => App\Chatbot\ChatbotAnswerController::class,
  'audit-run'       => App\Audit\AuditRunController::class,
  'audit-pdf'       => App\Audit\AuditPdfController::class,
  'simulateur-pdf'  => App\Simulator\QuotePdfController::class,
  'contact'         => App\Contact\ContactController::class,
  'carriere'        => App\Careers\JobOfferController::class,
  'carrieres'       => App\Careers\JobBoardController::class,
  'sitemap'         => App\Seo\SitemapController::class,
  'article'         => App\Content\ArticleController::class,
  'page'            => App\Content\CmsPageController::class,
  'equipe'          => App\Content\TeamMemberController::class,
  'realisation'     => App\Content\CaseStudyController::class,
  'service'         => App\Content\ServicePageController::class,
];
