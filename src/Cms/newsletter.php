<?php
// Newsletter : inscription avec double confirmation (RGPD), stockée dans MySQL (table newsletter_subscribers).
// La table est créée automatiquement au premier usage ; database/newsletter.sql fournit le même schéma.

const NL_SITE = 'https://primevisionsolutions.fr';

/** Service v2 des abonnements (App\Newsletter\NewsletterSubscriptions). */
function nl_service(): App\Newsletter\NewsletterSubscriptions {
  static $service = null;
  return $service ??= new App\Newsletter\NewsletterSubscriptions(
    static fn(): bool => function_exists('cms_db_enabled') && cms_db_enabled(),
    static fn(): PDO => cms_db(),
    pvs_schema_guard(),
    new App\Infrastructure\Mail\NativeMailer(),
    SITE,
    MAIL,
    NL_SITE,
    __FILE__,
  );
}

/** @deprecated Utiliser nl_service()->isReady(). */
function nl_ready(): bool {
  return nl_service()->isReady();
}

// Formulaire d'inscription (pied de page et page /newsletter). Fonctionne sans JavaScript.
function nl_form(string $id, string $source): string {
  $t = '';
  if ($source === 'page') {
    pvs_session_start();
  }
  if (session_status() === PHP_SESSION_ACTIVE) {
    $_SESSION['nl_t'] ??= bin2hex(random_bytes(16));
    $t = e($_SESSION['nl_t']);
  }
  $curL = function_exists('pvs_current_lang') ? pvs_current_lang() : 'fr';
  $ph = function_exists('t') ? t('ft.news_ph', 'nom@entreprise.fr') : 'nom@entreprise.fr';
  $bt = function_exists('t') ? t('ft.news_btn', 'S’inscrire') : 'S’inscrire';
  $pr = function_exists('t') ? t('ft.privacy', 'Confidentialité') : 'Confidentialité';
  $emLbl = function_exists('t') ? t('cnt.f_email', 'E-mail') : 'E-mail';
  $consentTxt = match ($curL) {
    'en' => 'I agree to receive the Prime Vision Solutions newsletter. Unsubscribe anytime.',
    'it' => 'Accetto di ricevere la newsletter di Prime Vision Solutions. Posso disiscrivermi in qualsiasi momento.',
    default => 'J’accepte de recevoir la newsletter de Prime Vision Solutions. Je peux me désinscrire à tout moment.',
  };
  $errMail = match ($curL) {
    'en' => 'Please enter a valid email address, e.g. name@company.com.',
    'it' => 'Inserisci un indirizzo email valido, es. nome@azienda.it.',
    default => 'Indiquez une adresse e-mail valide, par exemple nom@entreprise.fr.',
  };
  $errCons = match ($curL) {
    'en' => 'Please check the box to confirm your consent.',
    'it' => 'Spunta la casella per confermare il tuo consenso.',
    default => 'Cochez la case pour confirmer votre accord.',
  };
  $sending = match ($curL) {
    'en' => 'Sending…',
    'it' => 'Invio in corso…',
    default => 'Envoi en cours…',
  };
  $errGen = match ($curL) {
    'en' => 'An error occurred. Please try again.',
    'it' => 'Si è verificato un errore. Riprova.',
    default => 'Une erreur est survenue. Réessayez.',
  };
  $errNet = match ($curL) {
    'en' => 'Unable to send your request. Please check your connection.',
    'it' => 'Impossibile inviare la richiesta. Verifica la tua connessione.',
    default => 'Impossible d’envoyer la demande. Vérifiez votre connexion.',
  };
  return '<form class="nl-form" method="post" action="/newsletter" data-nl novalidate'
    .' data-err-mail="'.e($errMail).'" data-err-consent="'.e($errCons).'" data-sending="'.e($sending).'" data-err-gen="'.e($errGen).'" data-err-net="'.e($errNet).'">'
    .'<input type="hidden" name="t" value="'.$t.'"><input type="hidden" name="src" value="'.e($source).'">'
    .'<div class="nl-row"><label class="sr" for="nl-e-'.e($id).'">'.e($emLbl).'</label>'
    .'<input id="nl-e-'.e($id).'" name="email" type="email" autocomplete="email" inputmode="email" maxlength="254" placeholder="'.e($ph).'" required>'
    .'<button class="btn nl-btn" type="submit">'.e($bt).'</button></div>'
    .'<label class="nl-consent"><input type="checkbox" name="consent" value="1" required><span>'.e($consentTxt).' <a href="/confidentialite#newsletter">'.e($pr).'</a></span></label>'
    .'<div class="hp" aria-hidden="true"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div>'
    .'<p class="nl-status" role="status" aria-live="polite"></p></form>';
}
