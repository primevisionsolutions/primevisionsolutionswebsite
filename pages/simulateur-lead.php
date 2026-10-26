<?php
declare(strict_types=1);

pvs_session_start();
require_once SRC_PATH.'/Cms/simulator.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');

function pvs_sim_reply(int $status, array $data): never {
  http_response_code($status);
  echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  exit;
}

$isEnSimLead = pvs_current_lang() === 'en';
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
  pvs_sim_reply(405, ['ok' => false, 'message' => $isEnSimLead ? 'Method not allowed.' : 'Méthode non autorisée.']);
}

$input = Security::readJsonBody(65536);
if (!is_array($input)) {
  pvs_sim_reply(400, ['ok' => false, 'message' => $isEnSimLead ? 'Invalid estimate payload.' : 'Données de simulation invalides.']);
}

$token = (string)($input['csrf'] ?? '');
if (empty($_SESSION['pvs_sim_csrf']) || !hash_equals((string)$_SESSION['pvs_sim_csrf'], $token)) {
  pvs_sim_reply(403, ['ok' => false, 'message' => $isEnSimLead ? 'Your session has expired. Reload the page and try again.' : 'Votre session a expiré. Rechargez la page puis réessayez.']);
}

if (!empty($input['website'])) {
  pvs_sim_reply(200, ['ok' => true, 'message' => $isEnSimLead ? 'Thank you, your estimate has been submitted.' : 'Merci, votre estimation a bien été transmise.']);
}

$now = time();
$recent = array_values(array_filter($_SESSION['pvs_sim_submits'] ?? [], static fn($t) => is_int($t) && $t > $now - 3600));
if (count($recent) >= 6 || !Security::rateLimit('simulateur-lead', 8, 3600)) {
  pvs_sim_reply(429, ['ok' => false, 'message' => $isEnSimLead ? 'Too many requests sent recently. Please try again in a few minutes.' : 'Trop de demandes ont été envoyées récemment. Réessayez dans quelques minutes.']);
}

$cleanOne = static fn(string $s): string => trim((string)preg_replace('/[\r\n\x00-\x1F\x7F]+/u', ' ', $s));
$name    = $cleanOne((string)($input['name'] ?? ''));
$company = $cleanOne((string)($input['company'] ?? ''));
$email   = trim((string)($input['email'] ?? ''));
$phone   = $cleanOne((string)($input['phone'] ?? ''));
$note    = trim((string)preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]+/u', ' ', str_replace("\r\n", "\n", (string)($input['note'] ?? ''))));
if (mb_strlen($note, 'UTF-8') > 1200) {
  $note = mb_substr($note, 0, 1200, 'UTF-8').'…';
}
$consent = !empty($input['consent']);

if ($name === '' || mb_strlen($name, 'UTF-8') > 190) {
  pvs_sim_reply(422, ['ok' => false, 'field' => 'name', 'message' => $isEnSimLead ? 'Please enter your full name.' : 'Veuillez indiquer votre nom et prénom.']);
}
if (mb_strlen($email, 'UTF-8') > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
  pvs_sim_reply(422, ['ok' => false, 'field' => 'email', 'message' => $isEnSimLead ? 'Please enter a valid work email address.' : 'Veuillez saisir une adresse e-mail professionnelle valide.']);
}
if ($phone !== '' && !preg_match('/^[0-9 +().\-]{6,30}$/', $phone)) {
  pvs_sim_reply(422, ['ok' => false, 'field' => 'phone', 'message' => $isEnSimLead ? 'Please enter a valid phone number.' : 'Veuillez saisir un numéro de téléphone valide.']);
}
if (mb_strlen($company, 'UTF-8') > 190) {
  pvs_sim_reply(422, ['ok' => false, 'field' => 'company', 'message' => $isEnSimLead ? 'Company name is too long (190 characters max).' : 'Le nom de l’entreprise est trop long (190 caractères max).']);
}
if (!$consent) {
  pvs_sim_reply(422, ['ok' => false, 'field' => 'consent', 'message' => $isEnSimLead ? 'Please agree to be contacted to receive your exact quote.' : 'Veuillez accepter d’être recontacté pour recevoir votre devis définitif.']);
}

$configInput = is_array($input['config'] ?? null) ? $input['config'] : [];
$calc = pvs_sim_compute($configInput, $services, $tarifs, $slugs);

$rawRef = $cleanOne((string)($input['ref'] ?? ''));
$ref = preg_match('/^EST-\d{8}-[A-Z0-9]{4}$/', $rawRef)
  ? $rawRef
  : 'EST-'.date('Ymd').'-'.strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));

$summaryText = pvs_sim_text_summary($calc, $ref, $note);
$subjectText = 'Estimation simulateur ('.$ref.') : '.$calc['service_label'];
$recipient   = defined('MAIL') && MAIL !== '' ? MAIL : 'contact@primevisionsolutions.fr';

$dbOn = function_exists('cms_db_enabled') && cms_db_enabled();
$storedInDb = false;

if ($dbOn) {
  try {
    $db = Database::connection();
    $stmt = $db->prepare(
      'INSERT INTO contact_requests (name,email,phone,company,subject,message,service_code,status,consent_at)
       VALUES (:name,:email,:phone,:company,:subject,:message,:service,:status,NOW())'
    );
    $stmt->execute([
      'name'    => $name,
      'email'   => $email,
      'phone'   => $phone !== '' ? $phone : null,
      'company' => $company !== '' ? $company : null,
      'subject' => $subjectText,
      'message' => $summaryText,
      'service' => $calc['service_code'],
      'status'  => 'new',
    ]);
    $storedInDb = true;
  } catch (Throwable $e) {
    error_log('PVS simulator lead DB insert failed: '.$e->getMessage());
    pvs_sim_reply(500, ['ok' => false, 'message' => $isEnSimLead ? 'Could not save your estimate right now. You can download your PDF or email us at '.$recipient.'.' : 'Impossible d’enregistrer votre estimation pour le moment. Vous pouvez télécharger votre PDF ou nous écrire à '.$recipient.'.']);
  }
}

$mailBody = "Nouvelle demande de devis issue du Simulateur de budget Prime Vision Solutions\n\n"
  . "Nom : {$name}\n"
  . ($company !== '' ? "Entreprise : {$company}\n" : '')
  . "E-mail : {$email}\n"
  . ($phone !== '' ? "Téléphone : {$phone}\n" : '')
  . "\n".$summaryText."\n\n"
  . "Consentement donné le : ".date('Y-m-d H:i:s');

$safeRecip  = Security::cleanEmailHeader($recipient);
$safeReply  = Security::cleanEmailHeader($email);
$encodedSub = function_exists('mb_encode_mimeheader') ? mb_encode_mimeheader(Security::cleanEmailHeader($subjectText), 'UTF-8') : Security::cleanEmailHeader($subjectText);
$headers    = "From: Prime Vision Solutions <{$safeRecip}>\r\nReply-To: {$safeReply}\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8";
$mailSent   = @mail($safeRecip, $encodedSub, $mailBody, $headers);

if (!$dbOn && !$mailSent) {
  pvs_sim_reply(503, ['ok' => false, 'message' => $isEnSimLead ? 'Submission unavailable in offline mode without a configured database. Your PDF estimate remains downloadable right below.' : 'Envoi indisponible en environnement hors-ligne sans base configurée. Votre devis PDF reste téléchargeable immédiatement ci-dessous.']);
}

$_SESSION['pvs_sim_submits'] = array_merge($recent, [$now]);
$_SESSION['pvs_sim_csrf'] = bin2hex(random_bytes(32));

pvs_sim_reply(200, [
  'ok'        => true,
  'ref'       => $ref,
  'stored_db' => $storedInDb,
  'mail_sent' => $mailSent,
  'next_csrf' => $_SESSION['pvs_sim_csrf'],
  'message'   => $isEnSimLead
    ? 'Your configuration ('.$ref.') has been sent to our team! A Prime Vision Solutions specialist will reply within 24 business hours with your exact fixed-price quote.'
    : 'Votre configuration ('.$ref.') a bien été transmise à notre équipe ! Un expert Prime Vision Solutions vous recontactera sous 24 h ouvrées avec votre devis définitif.',
]);
