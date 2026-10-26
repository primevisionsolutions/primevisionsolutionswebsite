<?php
// Newsletter : inscription (POST), confirmation (?a=confirm&t=…) et désinscription (?a=unsub&t=…).
// Double consentement : l'adresse n'est active qu'après clic sur le lien reçu par e-mail.
require_once SRC_PATH.'/Cms/newsletter.php';
pvs_session_start();
header('X-Robots-Tag: noindex, follow');
header('Cache-Control: no-store');

$json = stripos((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json') !== false;
$okMsg = 'Merci ! Si cette adresse est valide, vous allez recevoir un e-mail pour confirmer votre inscription. Pensez à vérifier vos courriers indésirables.';
$respond = function (bool $ok, string $msg, int $code = 200) use ($json): never {
  if ($json) {
    http_response_code($code); header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => $ok, 'message' => $msg], JSON_UNESCAPED_UNICODE); exit;
  }
  $_SESSION['nl_flash'] = [$ok, $msg];
  header('Location: '.PVS_BASE.'/newsletter', true, 303); exit;
};

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
  $post = fn(string $k): string => isset($_POST[$k]) && is_scalar($_POST[$k]) ? trim((string)$_POST[$k]) : '';
  if (empty($_SESSION['nl_t']) || !hash_equals((string)$_SESSION['nl_t'], $post('t'))) $respond(false, 'Votre session a expiré. Rechargez la page puis réessayez.', 403);
  if ($post('website') !== '') $respond(true, $okMsg); // robot : on ignore silencieusement
  $now = time();
  $hits = array_values(array_filter((array)($_SESSION['nl_hits'] ?? []), fn($x) => is_int($x) && $x > $now - 3600));
  if (count($hits) >= 5 || !Security::rateLimit('newsletter-sub', 8, 3600)) $respond(false, 'Trop de tentatives. Réessayez dans un moment.', 429);
  $email = mb_strtolower($post('email'));
  if ($email === '' || mb_strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) $respond(false, 'Indiquez une adresse e-mail valide, par exemple nom@entreprise.fr.', 422);
  if ($post('consent') !== '1') $respond(false, 'Cochez la case pour confirmer votre accord.', 422);
  if (!nl_ready()) $respond(false, 'L’inscription n’est pas disponible pour le moment. Écrivez-nous à '.MAIL.'.', 503);
  $_SESSION['nl_hits'] = array_merge($hits, [$now]);
  $src = in_array($post('src'), ['footer', 'page'], true) ? $post('src') : 'site';
  try { $r = nl_subscribe($email, $src); }
  catch (Throwable $e) { error_log('Newsletter : '.$e->getMessage()); $respond(false, 'Une erreur est survenue. Réessayez dans quelques instants.', 500); }
  if ($r === 'mailfail') $respond(false, 'L’e-mail de confirmation n’a pas pu être envoyé. Réessayez plus tard ou écrivez-nous à '.MAIL.'.', 500);
  $respond(true, $okMsg); // même réponse pour « déjà inscrit » : on ne révèle pas quelles adresses sont connues
}

$a = (string)($_GET['a'] ?? '');
$t = isset($_GET['t']) && is_scalar($_GET['t']) ? (string)$_GET['t'] : '';
$h1 = 'La newsletter Prime Vision';
$lead = 'Conseils web, e-commerce et IA pour votre entreprise : un ou deux e-mails par mois, sans spam.';
$state = null; $showForm = true;

if ($a === 'confirm' || $a === 'unsub') {
  $showForm = false;
  try { $done = nl_ready() && ($a === 'confirm' ? nl_confirm($t) : nl_unsubscribe($t)); }
  catch (Throwable $e) { error_log('Newsletter : '.$e->getMessage()); $done = false; }
  if ($a === 'confirm') {
    $h1 = $done ? 'Inscription confirmée' : 'Lien invalide ou expiré';
    $state = $done ? [true, 'Merci, votre adresse est confirmée. Vous recevrez nos prochains conseils par e-mail.']
                   : [false, 'Ce lien n’est plus valable. Vous pouvez vous inscrire à nouveau ci-dessous.'];
  } else {
    $h1 = $done ? 'Vous êtes désinscrit' : 'Lien invalide';
    $state = $done ? [true, 'Votre adresse a bien été retirée de la newsletter. Vous ne recevrez plus nos e-mails.']
                   : [false, 'Ce lien de désinscription n’est pas valable. Écrivez-nous à '.MAIL.' et nous nous en occupons.'];
  }
  $lead = '';
  if (!$done && $a === 'confirm') $showForm = true;
} elseif (!empty($_SESSION['nl_flash'])) {
  $state = $_SESSION['nl_flash']; unset($_SESSION['nl_flash']);
}

$page = 'newsletter'; $title = 'Newsletter | Prime Vision Solutions'; $desc = 'Inscrivez-vous à la newsletter de Prime Vision Solutions : conseils web, e-commerce et IA pour TPE et PME.';
$crumbTrail = [['Newsletter', 'https://primevisionsolutions.fr/newsletter']];
include TEMPLATES_PATH.'/header.php'; ?>
<section class="band dark center" style="padding-bottom:3.5rem"><span class="orb o1" data-par="-.08"></span><span class="orb o2" data-par=".06"></span>
<div class="wrap" style="position:relative"><h1 class="post-h1" data-r><?= e($h1) ?></h1><?php if ($lead !== ''): ?><p class="lead" data-r style="--i:1"><?= e($lead) ?></p><?php endif; ?></div></section>

<section class="band"><div class="wrap nl-page">
  <?php if ($state): ?><p class="notice<?= $state[0] ? '' : ' err' ?>" role="status"><?= e($state[1]) ?></p><?php endif; ?>
  <?php if ($showForm): ?><?= nl_form('page', 'page') ?><?php endif; ?>
  <div class="actions"><a class="btn<?= $showForm ? ' alt' : '' ?>" href="/blog">Lire le blog</a><a class="btn alt" href="/">Retour à l’accueil</a></div>
</div></section>
<?php include TEMPLATES_PATH.'/footer.php'; ?>
