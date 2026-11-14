<?php
// Pages migrées vers l'architecture de la version 2 : nom de page (voir config/routes.php) => service du conteneur.
// Une page absente de cette liste est encore servie par son script historique pages/<page>.php.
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
];
