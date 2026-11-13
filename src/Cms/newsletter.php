<?php
// Newsletter : inscription avec double confirmation (RGPD), stockée dans MySQL (table newsletter_subscribers).
// La table est créée automatiquement au premier usage ; database/newsletter.sql fournit le même schéma.

const NL_SITE = 'https://primevisionsolutions.fr';

function nl_ready(): bool {
  static $ok = null;
  if ($ok !== null) return $ok;
  if (!function_exists('cms_db_enabled') || !cms_db_enabled()) return $ok = false;
  try {
    cms_db()->exec("CREATE TABLE IF NOT EXISTS newsletter_subscribers (
      id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      email VARCHAR(254) NOT NULL UNIQUE,
      token CHAR(48) NOT NULL UNIQUE,
      status ENUM('pending','confirmed','unsubscribed') NOT NULL DEFAULT 'pending',
      source VARCHAR(40) NOT NULL DEFAULT 'site',
      consent_at DATETIME NULL,
      confirmed_at DATETIME NULL,
      unsubscribed_at DATETIME NULL,
      last_sent_at DATETIME NULL,
      created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      INDEX idx_nl_status (status, created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    return $ok = true;
  } catch (Throwable $e) { error_log('Newsletter : '.$e->getMessage()); return $ok = false; }
}

function nl_mail(string $to, string $subject, string $body): bool {
  $safeTo   = Security::cleanEmailHeader($to);
  $safeFrom = Security::cleanEmailHeader(MAIL);
  $safeSite = Security::cleanEmailHeader(SITE);
  if ($safeTo === '' || !filter_var($safeTo, FILTER_VALIDATE_EMAIL)) return false;
  $headers = 'From: '.$safeSite.' <'.$safeFrom.">\r\nReply-To: ".$safeFrom."\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8";
  $subject = function_exists('mb_encode_mimeheader') ? mb_encode_mimeheader(Security::cleanEmailHeader($subject), 'UTF-8') : Security::cleanEmailHeader($subject);
  $sent = @mail($safeTo, $subject, $body, $headers);
  if (!$sent) error_log('Newsletter : mail() a échoué.');
  return $sent;
}

function nl_mail_confirm(string $email, string $token): bool {
  $curL = function_exists('pvs_current_lang') ? pvs_current_lang() : 'fr';
  $link = NL_SITE.'/newsletter?a=confirm&t='.$token.($curL !== 'fr' ? '&lang='.urlencode($curL) : '');
  if ($curL === 'en') {
    $body = "Hello,\n\nYou requested to subscribe to the ".SITE." newsletter.\n\n"
          ."Please click the link below to confirm your subscription:\n$link\n\n"
          ."If you did not initiate this request, simply ignore this email — you will not be subscribed.\n\n"
          ."— ".SITE."\n".NL_SITE."\n";
    return nl_mail($email, 'Confirm your newsletter subscription', $body);
  }
  if ($curL === 'it') {
    $body = "Buongiorno,\n\nHai richiesto l’iscrizione alla newsletter di ".SITE.".\n\n"
          ."Per confermare la tua iscrizione, clicca su questo link:\n$link\n\n"
          ."Se non hai effettuato tu questa richiesta, ignora semplicemente questo messaggio: non riceverai alcuna email.\n\n"
          ."— ".SITE."\n".NL_SITE."\n";
    return nl_mail($email, 'Conferma la tua iscrizione alla newsletter', $body);
  }
  $body = "Bonjour,\n\nVous avez demandé à recevoir la newsletter de ".SITE.".\n\n"
        ."Pour confirmer votre inscription, cliquez sur ce lien :\n$link\n\n"
        ."Si vous n’êtes pas à l’origine de cette demande, ignorez simplement ce message : vous ne recevrez rien.\n\n"
        ."— ".SITE."\n".NL_SITE."\n";
  return nl_mail($email, 'Confirmez votre inscription à la newsletter', $body);
}

/** @return string 'sent' | 'already' | 'throttled' | 'mailfail' */
function nl_subscribe(string $email, string $source = 'site'): string {
  $db = cms_db();
  // Les inscriptions jamais confirmées sont supprimées après 7 jours.
  $db->exec("DELETE FROM newsletter_subscribers WHERE status = 'pending' AND created_at < (NOW() - INTERVAL 7 DAY)");
  $st = $db->prepare('SELECT id, token, status, (last_sent_at IS NOT NULL AND last_sent_at > (NOW() - INTERVAL 10 MINUTE)) AS recent FROM newsletter_subscribers WHERE email = :e LIMIT 1');
  $st->execute(['e' => $email]);
  $row = $st->fetch();

  if (!$row) {
    $token = bin2hex(random_bytes(24));
    try {
      $db->prepare("INSERT INTO newsletter_subscribers (email, token, status, source, consent_at, last_sent_at) VALUES (:e, :t, 'pending', :s, NOW(), NOW())")
         ->execute(['e' => $email, 't' => $token, 's' => $source]);
    } catch (Throwable $e) { return 'throttled'; } // doublon concurrent
  } elseif ($row['status'] === 'confirmed') {
    return 'already';
  } elseif ($row['status'] === 'pending') {
    if ((int)$row['recent'] === 1) return 'throttled';
    $token = (string)$row['token'];
    $db->prepare('UPDATE newsletter_subscribers SET last_sent_at = NOW() WHERE id = :i')->execute(['i' => $row['id']]);
  } else { // désinscrit : nouvelle demande, nouveau consentement
    $token = bin2hex(random_bytes(24));
    $db->prepare("UPDATE newsletter_subscribers SET token = :t, status = 'pending', source = :s, consent_at = NOW(), unsubscribed_at = NULL, confirmed_at = NULL, last_sent_at = NOW() WHERE id = :i")
       ->execute(['t' => $token, 's' => $source, 'i' => $row['id']]);
  }
  return nl_mail_confirm($email, $token) ? 'sent' : 'mailfail';
}

function nl_confirm(string $token): bool {
  if (!preg_match('/^[a-f0-9]{48}$/', $token)) return false;
  $db = cms_db();
  $up = $db->prepare("UPDATE newsletter_subscribers SET status = 'confirmed', confirmed_at = NOW() WHERE token = :t AND status = 'pending'");
  $up->execute(['t' => $token]);
  if ($up->rowCount() > 0) return true;
  $st = $db->prepare('SELECT status FROM newsletter_subscribers WHERE token = :t LIMIT 1');
  $st->execute(['t' => $token]);
  return $st->fetchColumn() === 'confirmed'; // lien déjà utilisé
}

function nl_unsubscribe(string $token): bool {
  if (!preg_match('/^[a-f0-9]{48}$/', $token)) return false;
  $db = cms_db();
  $up = $db->prepare("UPDATE newsletter_subscribers SET status = 'unsubscribed', unsubscribed_at = NOW() WHERE token = :t AND status <> 'unsubscribed'");
  $up->execute(['t' => $token]);
  if ($up->rowCount() > 0) return true;
  $st = $db->prepare('SELECT 1 FROM newsletter_subscribers WHERE token = :t LIMIT 1');
  $st->execute(['t' => $token]);
  return (bool)$st->fetchColumn();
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
