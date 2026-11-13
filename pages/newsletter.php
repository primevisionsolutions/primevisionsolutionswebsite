<?php
// Newsletter : inscription (POST), confirmation (?a=confirm&t=…) et désinscription (?a=unsub&t=…).
// Double consentement : l'adresse n'est active qu'après clic sur le lien reçu par e-mail.
require_once SRC_PATH.'/Cms/newsletter.php';
pvs_session_start();
header('X-Robots-Tag: noindex, follow');
header('Cache-Control: no-store');

$nlLang = pvs_current_lang();
$json = stripos((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json') !== false;
$okMsg = match ($nlLang) {
  'en' => 'Thank you! If this address is valid, we just sent you a confirmation email. Remember to check your spam folder.',
  'it' => 'Grazie! Se l’indirizzo è valido, ti abbiamo appena inviato un’email di conferma. Ricorda di controllare anche la cartella spam.',
  default => 'Merci ! Si cette adresse est valide, vous allez recevoir un e-mail pour confirmer votre inscription. Pensez à vérifier vos courriers indésirables.',
};
$respond = function (bool $ok, string $msg, int $code = 200) use ($json): never {
  if ($json) {
    http_response_code($code); header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => $ok, 'message' => $msg], JSON_UNESCAPED_UNICODE); exit;
  }
  $_SESSION['nl_flash'] = [$ok, $msg];
  header('Location: '.PVS_BASE.'/newsletter', true, 303); exit;
};

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && ($_GET['a'] ?? '') === 'csrf') {
  $_SESSION['nl_t'] ??= bin2hex(random_bytes(16));
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode(['ok' => true, 'csrf' => $_SESSION['nl_t']], JSON_UNESCAPED_UNICODE);
  exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
  $post = fn(string $k): string => isset($_POST[$k]) && is_scalar($_POST[$k]) ? trim((string)$_POST[$k]) : '';
  if (empty($_SESSION['nl_t']) || !hash_equals((string)$_SESSION['nl_t'], $post('t'))) {
    $respond(false, match ($nlLang) {
      'en' => 'Your session has expired. Please reload the page and try again.',
      'it' => 'La sessione è scaduta. Ricarica la pagina e riprova.',
      default => 'Votre session a expiré. Rechargez la page puis réessayez.',
    }, 403);
  }
  if ($post('website') !== '') $respond(true, $okMsg);
  $now = time();
  $hits = array_values(array_filter((array)($_SESSION['nl_hits'] ?? []), fn($x) => is_int($x) && $x > $now - 3600));
  if (count($hits) >= 5 || !Security::rateLimit('newsletter-sub', 8, 3600)) {
    $respond(false, match ($nlLang) {
      'en' => 'Too many attempts. Please try again in a moment.',
      'it' => 'Troppi tentativi. Riprova tra qualche istante.',
      default => 'Trop de tentatives. Réessayez dans un moment.',
    }, 429);
  }
  $email = mb_strtolower($post('email'));
  if ($email === '' || mb_strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $respond(false, match ($nlLang) {
      'en' => 'Please enter a valid email address, e.g. name@company.com.',
      'it' => 'Inserisci un indirizzo email valido, es. nome@azienda.it.',
      default => 'Indiquez une adresse e-mail valide, par exemple nom@entreprise.fr.',
    }, 422);
  }
  if ($post('consent') !== '1') {
    $respond(false, match ($nlLang) {
      'en' => 'Please check the box to confirm your consent.',
      'it' => 'Spunta la casella per confermare il tuo consenso.',
      default => 'Cochez la case pour confirmer votre accord.',
    }, 422);
  }
  if (!nl_ready()) {
    $respond(false, match ($nlLang) {
      'en' => 'Newsletter signup is temporarily unavailable. Feel free to email us at '.MAIL.'.',
      'it' => 'L’iscrizione alla newsletter è temporaneamente non disponibile. Scrivici pure a '.MAIL.'.',
      default => 'L’inscription n’est pas disponible pour le moment. Écrivez-nous à '.MAIL.'.',
    }, 503);
  }
  $_SESSION['nl_hits'] = array_merge($hits, [$now]);
  $src = in_array($post('src'), ['footer', 'page'], true) ? $post('src') : 'site';
  try { $r = nl_subscribe($email, $src); }
  catch (Throwable $e) {
    error_log('Newsletter : '.$e->getMessage());
    $respond(false, match ($nlLang) {
      'en' => 'An error occurred. Please try again shortly.',
      'it' => 'Si è verificato un errore. Riprova tra pochi istanti.',
      default => 'Une erreur est survenue. Réessayez dans quelques instants.',
    }, 500);
  }
  if ($r === 'mailfail') {
    $respond(false, match ($nlLang) {
      'en' => 'Confirmation email could not be sent. Please try again later or write to '.MAIL.'.',
      'it' => 'Impossibile inviare l’email di conferma. Riprova più tardi oppure scrivici a '.MAIL.'.',
      default => 'L’e-mail de confirmation n’a pas pu être envoyé. Réessayez plus tard ou écrivez-nous à '.MAIL.'.',
    }, 500);
  }
  $respond(true, $okMsg);
}

$a = (string)($_GET['a'] ?? '');
$tok = isset($_GET['t']) && is_scalar($_GET['t']) ? (string)$_GET['t'] : '';
$h1 = t('nl.h1', 'La newsletter Prime Vision');
$lead = t('nl.lead', 'Conseils web, e-commerce et IA pour votre entreprise : un ou deux e-mails par mois, sans spam.');
$state = null; $showForm = true;

if ($a === 'confirm' || $a === 'unsub') {
  $showForm = false;
  try { $done = nl_ready() && ($a === 'confirm' ? nl_confirm($tok) : nl_unsubscribe($tok)); }
  catch (Throwable $e) { error_log('Newsletter : '.$e->getMessage()); $done = false; }
  if ($a === 'confirm') {
    $h1 = $done
      ? match ($nlLang) { 'en' => 'Subscription confirmed', 'it' => 'Iscrizione confermata', default => 'Inscription confirmée' }
      : match ($nlLang) { 'en' => 'Invalid or expired link', 'it' => 'Link non valido o scaduto', default => 'Lien invalide ou expiré' };
    $state = $done
      ? [true, match ($nlLang) {
          'en' => 'Thank you — your email address is confirmed! You will receive our upcoming practical guides by email.',
          'it' => 'Grazie, il tuo indirizzo email è stato confermato! Riceverai le nostre prossime guide pratiche via email.',
          default => 'Merci, votre adresse est confirmée. Vous recevrez nos prochains conseils par e-mail.',
        }]
      : [false, match ($nlLang) {
          'en' => 'This confirmation link is no longer valid. You can subscribe again below.',
          'it' => 'Questo link di conferma non è più valido. Puoi iscriverti nuovamente qui sotto.',
          default => 'Ce lien n’est plus valable. Vous pouvez vous inscrire à nouveau ci-dessous.',
        }];
  } else {
    $h1 = $done
      ? match ($nlLang) { 'en' => 'You have been unsubscribed', 'it' => 'Disiscrizione completata', default => 'Vous êtes désinscrit' }
      : match ($nlLang) { 'en' => 'Invalid link', 'it' => 'Link non valido', default => 'Lien invalide' };
    $state = $done
      ? [true, match ($nlLang) {
          'en' => 'Your email address has been removed from our newsletter. You will no longer receive emails from us.',
          'it' => 'Il tuo indirizzo email è stato rimosso dalla newsletter. Non riceverai più le nostre comunicazioni.',
          default => 'Votre adresse a bien été retirée de la newsletter. Vous ne recevrez plus nos e-mails.',
        }]
      : [false, match ($nlLang) {
          'en' => 'This unsubscribe link is invalid. Write to '.MAIL.' and we will remove your address promptly.',
          'it' => 'Questo link di disiscrizione non è valido. Scrivici a '.MAIL.' e rimuoveremo subito il tuo indirizzo.',
          default => 'Ce lien de désinscription n’est pas valable. Écrivez-nous à '.MAIL.' et nous nous en occupons.',
        }];
  }
  $lead = '';
  if (!$done && $a === 'confirm') $showForm = true;
} elseif (!empty($_SESSION['nl_flash'])) {
  $state = $_SESSION['nl_flash']; unset($_SESSION['nl_flash']);
}

$page = 'newsletter';
$title = t('nl.seo.title', 'Newsletter | Prime Vision');
$desc = t('nl.seo.desc', 'Inscrivez-vous à la newsletter de Prime Vision Solutions : conseils web, e-commerce et IA pour TPE et PME.');
$crumbTrail = [['Newsletter', 'https://primevisionsolutions.fr/newsletter']];
include TEMPLATES_PATH.'/header.php'; ?>
<section class="band dark center" style="padding-bottom:3.5rem"><span class="orb o1" data-par="-.08"></span><span class="orb o2" data-par=".06"></span>
<div class="wrap" style="position:relative"><h1 class="post-h1" data-r><?= e($h1) ?></h1><?php if ($lead !== ''): ?><p class="lead" data-r style="--i:1"><?= e($lead) ?></p><?php endif; ?></div></section>

<section class="band"><div class="wrap nl-page">
  <?php if ($state): ?><p class="notice<?= $state[0] ? '' : ' err' ?>" role="status"><?= e($state[1]) ?></p><?php endif; ?>
  <?php if ($showForm): ?><?= nl_form('page', 'page') ?><?php endif; ?>
  <div class="actions"><a class="btn<?= $showForm ? ' alt' : '' ?>" href="/blog"><?= e(match ($nlLang) { 'en' => 'Browse the blog', 'it' => 'Leggi il blog', default => 'Lire le blog' }) ?></a><a class="btn alt" href="/"><?= e(t('e404.home', 'Retour à l’accueil')) ?></a></div>
</div></section>
<?php include TEMPLATES_PATH.'/footer.php'; ?>
