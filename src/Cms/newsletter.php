<?php
// Newsletter : inscription avec double confirmation (RGPD), stockée dans MySQL (table newsletter_subscribers).
// La table est créée automatiquement au premier usage ; database/newsletter.sql fournit le même schéma.

const NL_SITE = 'https://primevisionsolutions.fr';

/** @deprecated Utiliser \App\Newsletter\NewsletterModule::service(). */
function nl_service(): App\Newsletter\NewsletterSubscriptions  { return \App\Newsletter\NewsletterModule::service(); }

/** @deprecated Utiliser \App\Newsletter\NewsletterModule::ready(). */
function nl_ready(): bool  { return \App\Newsletter\NewsletterModule::ready(); }

// Formulaire d'inscription (pied de page et page /newsletter). Fonctionne sans JavaScript.
/** @deprecated Utiliser \App\Newsletter\NewsletterModule::form(). */
function nl_form(string $id, string $source): string  { return \App\Newsletter\NewsletterModule::form($id, $source); }
