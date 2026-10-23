<?php

require_once __DIR__.'/includes/session.php';
pvs_session_start();
require_once __DIR__.'/includes/config.php';
if (empty($_SESSION['t'])) $_SESSION['t'] = bin2hex(random_bytes(16));
$v = ['nom'=>'','email'=>'','tel'=>'','entreprise'=>'','service'=>$_GET['service'] ?? '','message'=>''];
$err = []; $sent = false;
if (isset($_GET['offre']) && $v['message']==='') $v['message'] = 'Offre qui m’intéresse : '.mb_substr(strip_tags((string)$_GET['offre']),0,60)."\n\n";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  foreach ($v as $k=>$_) $v[$k] = trim((string)($_POST[$k] ?? $v[$k]));
  if (!hash_equals($_SESSION['t'], (string)($_POST['t'] ?? ''))) $err['form'] = 'Votre session a expiré. Rechargez la page puis renvoyez le message.';
  elseif (!empty($_POST['website'])) $sent = true; // robot : on ignore silencieusement
  else {
    if ($v['nom']==='') $err['nom'] = 'Indiquez votre nom.';
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $err['email'] = 'Indiquez une adresse e-mail valide, par exemple nom@entreprise.fr.';
    if (!isset($services[$v['service']]) && $v['service']!=='autre') $err['service'] = 'Choisissez le service concerné.';
    if (mb_strlen($v['message']) < 10) $err['message'] = 'Décrivez votre projet en quelques mots (10 caractères minimum).';
    if (empty($_POST['consent'])) $err['consent'] = 'Cochez la case pour que nous puissions vous répondre.';
    if (TURNSTILE_SITE !== '') {
      if (!turnstile_verify((string)($_POST['cf-turnstile-response'] ?? ''))) $err['captcha'] = 'La vérification anti-robot a échoué. Réessayez.';
    } else {
      $ans = trim((string)($_POST['captcha'] ?? ''));
      if (!isset($_SESSION['ca']) || !ctype_digit($ans) || (int)$ans !== (int)$_SESSION['ca']) $err['captcha'] = 'Réponse incorrecte. Réessayez avec le nouveau calcul.';
    }
    if (!$err) {
      $clean = fn($s) => str_replace(["\r","\n"], ' ', $s);
      $svc = $services[$v['service']][0] ?? 'Autre';
      $body = "Nom : {$clean($v['nom'])}\nE-mail : {$v['email']}\nTéléphone : {$clean($v['tel'])}\nEntreprise : {$clean($v['entreprise'])}\nService : $svc\n\n{$v['message']}";
      $headers = "From: ".MAIL."\r\nReply-To: {$v['email']}\r\nContent-Type: text/plain; charset=UTF-8";
      $subject = mb_encode_mimeheader("Demande de devis : $svc", 'UTF-8');
      $stored = true;
      if (function_exists('cms_db_enabled') && cms_db_enabled()) {
        try {
          $db = Database::connection();
          $stmt = $db->prepare('INSERT INTO contact_requests (name,email,phone,company,subject,message,service_code,status,consent_at) VALUES (:name,:email,:phone,:company,:subject,:message,:service,:status,NOW())');
          $stmt->execute(['name'=>$v['nom'],'email'=>$v['email'],'phone'=>$v['tel'] ?: null,'company'=>$v['entreprise'] ?: null,'subject'=>'Demande de devis : '.$svc,'message'=>$v['message'],'service'=>$v['service'],'status'=>'new']);
        } catch (Throwable $e) { error_log('Contact request DB insert failed: '.$e->getMessage()); $stored = false; }
      }
      if (!$stored) $err['form'] = 'Votre demande n’a pas pu être enregistrée. Réessayez dans quelques instants ou écrivez-nous directement à '.MAIL.'.';
      elseif (mail(MAIL, $subject, $body, $headers)) { $sent = true; $_SESSION['t'] = bin2hex(random_bytes(16)); }
      else $err['form'] = 'La demande a été enregistrée, mais l’envoi de l’e-mail a échoué. Écrivez-nous directement à '.MAIL.'.';
    }
  }
}
// Question de calcul (utilisée seulement si Turnstile n'est pas configuré), renouvelée à chaque affichage.
if (TURNSTILE_SITE === '') { $qa = random_int(2, 9); $qb = random_int(2, 9); $_SESSION['ca'] = $qa + $qb; }
$page='contact'; $title='Devis site web, application ou chatbot IA | Prime Vision'; $desc='Contactez Prime Vision Solutions pour votre projet de site internet, e-commerce, application métier ou chatbot IA. Expliquez votre besoin et demandez un devis.';
include 'includes/header.php';
$e = fn($k) => isset($err[$k]) ? ' class="invalid" aria-invalid="true" aria-describedby="e-'.$k.'"' : '';
$m = fn($k) => isset($err[$k]) ? '<span class="msg-err" id="e-'.$k.'">'.$err[$k].'</span>' : '';
?>
<div class="wrap">
<div class="page-h"><h1>Demander un devis</h1><p>Décrivez votre projet. Nous répondons avec une première analyse et une proposition.</p></div>
<?php if ($sent): ?>
  <p class="notice" role="status">Merci, votre message est envoyé. Nous vous répondons rapidement à l’adresse indiquée.</p>
<?php else: ?>
  <?php if (isset($err['form'])): ?><p class="notice err" role="alert"><?= $err['form'] ?></p><?php endif; ?>
  <form method="post" action="/contact" novalidate>
    <input type="hidden" name="t" value="<?= $_SESSION['t'] ?>">
    <label>Nom complet <small>Obligatoire</small><input name="nom" autocomplete="name" required value="<?= htmlspecialchars($v['nom']) ?>"<?= $e('nom') ?>><?= $m('nom') ?></label>
    <label>Adresse e-mail <small>Obligatoire</small><input type="email" name="email" autocomplete="email" inputmode="email" placeholder="nom@entreprise.fr" required value="<?= htmlspecialchars($v['email']) ?>"<?= $e('email') ?>><?= $m('email') ?></label>
    <label>Téléphone <small>Facultatif</small><input type="tel" name="tel" autocomplete="tel" value="<?= htmlspecialchars($v['tel']) ?>"></label>
    <label>Entreprise <small>Facultatif</small><input name="entreprise" autocomplete="organization" value="<?= htmlspecialchars($v['entreprise']) ?>"></label>
    <label>Service concerné <small>Obligatoire</small><select name="service" required<?= $e('service') ?>>
      <option value="">Choisir un service</option>
      <?php foreach ($services as $k=>$s): ?><option value="<?= htmlspecialchars((string)$k) ?>"<?= $v['service']===$k?' selected':'' ?>><?= htmlspecialchars($s[0]) ?></option><?php endforeach; ?>
      <option value="autre"<?= $v['service']==='autre'?' selected':'' ?>>Autre ou je ne sais pas</option></select><?= $m('service') ?></label>
    <label>Votre projet <small>Obligatoire</small><textarea name="message" required<?= $e('message') ?>><?= htmlspecialchars($v['message']) ?></textarea><?= $m('message') ?></label>
    <div class="hp" aria-hidden="true"><label>Laisser vide<input name="website" tabindex="-1" autocomplete="off"></label></div>
    <?php if (TURNSTILE_SITE !== ''): ?>
    <div class="captcha">
      <div class="cf-turnstile" data-sitekey="<?= htmlspecialchars(TURNSTILE_SITE) ?>" data-language="fr" data-theme="auto"></div>
      <noscript><p class="notice err">Activez JavaScript pour valider la vérification anti-robot, ou écrivez-nous à <?= MAIL ?>.</p></noscript>
      <?= $m('captcha') ?>
    </div>
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    <?php else: ?>
    <label class="captcha">Vérification anti-robot <small>Obligatoire</small>
      <span class="cq">Combien font <?= $qa ?> + <?= $qb ?> ?</span>
      <input name="captcha" inputmode="numeric" pattern="[0-9]*" autocomplete="off" required<?= $e('captcha') ?>><?= $m('captcha') ?></label>
    <?php endif; ?>
    <label class="check"><input type="checkbox" name="consent" value="1" required<?= $e('consent') ?>><span>J’accepte que mes données servent à répondre à ma demande (<a href="/confidentialite">politique de confidentialité</a>).<?= $m('consent') ?></span></label>
    <button class="btn" type="submit">Envoyer ma demande</button>
  </form>
<?php endif; ?>
<p style="margin-top:2rem">Vous préférez écrire directement ? <a href="mailto:<?= MAIL ?>"><?= MAIL ?></a></p>
</div>
<?php include 'includes/footer.php'; ?>
