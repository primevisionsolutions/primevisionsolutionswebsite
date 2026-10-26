<?php
declare(strict_types=1);

pvs_session_start();
require_once SRC_PATH.'/Cms/site-audit.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');

function pvs_audit_lead_reply(int $status, array $data): never {
  http_response_code($status);
  echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  exit;
}

$isEnLead = pvs_current_lang() === 'en';
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
  pvs_audit_lead_reply(405, ['ok' => false, 'message' => $isEnLead ? 'Method not allowed.' : 'Méthode non autorisée.']);
}

$input = Security::readJsonBody(262144, 24);
if (!is_array($input)) {
  pvs_audit_lead_reply(400, ['ok' => false, 'message' => $isEnLead ? 'Invalid payload.' : 'Données invalides.']);
}

if (is_array($input['report'] ?? null) && (($input['report']['lang'] ?? '') === 'en')) {
  $isEnLead = true;
}

$token = (string)($input['csrf'] ?? '');
if (empty($_SESSION['pvs_audit_csrf']) || !hash_equals((string)$_SESSION['pvs_audit_csrf'], $token)) {
  pvs_audit_lead_reply(403, ['ok' => false, 'message' => $isEnLead ? 'Session expired. Reload the page and try again.' : 'Session expirée. Rechargez la page puis réessayez.']);
}

if (!empty($input['website'])) {
  pvs_audit_lead_reply(200, ['ok' => true, 'message' => $isEnLead ? 'Thank you, your audit report has been sent.' : 'Merci, votre diagnostic a bien été transmis.']);
}

$now = time();
$recent = array_values(array_filter($_SESSION['pvs_audit_leads'] ?? [], static fn($t) => is_int($t) && $t > $now - 3600));
if (count($recent) >= 6 || !Security::rateLimit('audit-lead', 8, 3600)) {
  pvs_audit_lead_reply(429, ['ok' => false, 'message' => $isEnLead ? 'Too many requests sent recently. Please wait a few minutes.' : 'Trop de demandes envoyées récemment. Patientez quelques minutes.']);
}

$report = is_array($input['report'] ?? null) ? $input['report'] : null;
$sig    = (string)($input['sig'] ?? '');
if ($report === null || !pvs_audit_verify($report, $sig)) {
  pvs_audit_lead_reply(403, ['ok' => false, 'message' => $isEnLead ? 'Audit report expired. Please run the scan again.' : 'Rapport d’audit expiré. Veuillez relancer l’analyse.']);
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
  pvs_audit_lead_reply(422, ['ok' => false, 'field' => 'name', 'message' => $isEnLead ? 'Please enter your full name.' : 'Veuillez renseigner votre nom et prénom.']);
}
if (mb_strlen($email, 'UTF-8') > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
  pvs_audit_lead_reply(422, ['ok' => false, 'field' => 'email', 'message' => $isEnLead ? 'Please enter a valid email address.' : 'Veuillez saisir une adresse e-mail valide.']);
}
if ($phone !== '' && !preg_match('/^[0-9 +().\-]{6,30}$/', $phone)) {
  pvs_audit_lead_reply(422, ['ok' => false, 'field' => 'phone', 'message' => $isEnLead ? 'Invalid phone number.' : 'Numéro de téléphone invalide.']);
}
if (!$consent) {
  pvs_audit_lead_reply(422, ['ok' => false, 'field' => 'consent', 'message' => $isEnLead ? 'Please agree to be contacted regarding your audit.' : 'Veuillez accepter d’être recontacté au sujet de votre audit.']);
}

$ref = (string)($report['ref'] ?? ('AUD-'.date('Ymd')));
$host = (string)($report['host'] ?? 'site');
$score = (int)($report['score'] ?? 0);
$summaryText = pvs_audit_text_summary($report, $note);
$subjectText = sprintf('Audit Web (%s) — %s (%d/100)', $ref, $host, $score);
$recipient   = defined('MAIL') && MAIL !== '' ? MAIL : 'contact@primevisionsolutions.fr';

// Détermine le service principal recommandé
$recKey = (string)($report['recommendations'][0]['service_key'] ?? 'web');
if (!in_array($recKey, ['web', 'app', 'shop', 'mobile', 'ai', 'data', 'ux', 'maint', 'autre'], true)) {
  $recKey = 'web';
}

$dbOn = function_exists('cms_db_enabled') && cms_db_enabled();
$storedInDb = false;

if ($dbOn) {
  try {
    $db = Database::connection();
    $stmt = $db->prepare(
      'INSERT INTO contact_requests (name,email,phone,company,subject,message,service_code,status,consent_at)
       VALUES (:name,:email,:phone,:company,:subject,:message,:service,:status,CURRENT_TIMESTAMP)'
    );
    $stmt->execute([
      'name'    => $name,
      'email'   => $email,
      'phone'   => $phone !== '' ? $phone : null,
      'company' => $company !== '' ? $company : null,
      'subject' => $subjectText,
      'message' => $summaryText,
      'service' => $recKey,
      'status'  => 'new',
    ]);
    $storedInDb = true;
  } catch (Throwable $e) {
    error_log('PVS audit lead DB insert failed: '.$e->getMessage());
    pvs_audit_lead_reply(500, ['ok' => false, 'message' => $isEnLead ? 'Could not save your request right now. You can download your PDF report above.' : 'Impossible d’enregistrer votre demande pour le moment. Vous pouvez télécharger votre rapport PDF ci-dessus.']);
  }
}

$mailBody = "Nouvelle demande d’analyse expert issue de l’Outil d’Audit Gratuit Prime Vision Solutions\n\n"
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
  pvs_audit_lead_reply(503, ['ok' => false, 'message' => $isEnLead ? 'Submission unavailable offline without an active database. Your PDF report remains downloadable immediately.' : 'Envoi indisponible hors-ligne sans base MySQL active. Votre rapport PDF reste téléchargeable immédiatement.']);
}

$_SESSION['pvs_audit_leads'] = array_merge($recent, [$now]);

pvs_audit_lead_reply(200, [
  'ok'        => true,
  'ref'       => $ref,
  'stored_db' => $storedInDb,
  'mail_sent' => $mailSent,
  'message'   => $isEnLead
    ? 'Your audit diagnosis ('.$ref.') has been sent! A Prime Vision Solutions specialist will reply within 24 business hours with your costed action plan.'
    : 'Votre diagnostic ('.$ref.') a bien été transmis ! Un expert Prime Vision Solutions vous recontactera sous 24 h ouvrées avec votre plan d’action chiffré.',
]);
