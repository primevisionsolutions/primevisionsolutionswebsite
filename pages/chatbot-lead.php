<?php
declare(strict_types=1);

pvs_session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');

function pvs_chat_reply(int $status, array $data): never {
  http_response_code($status);
  echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  exit;
}

$leadLang = pvs_current_lang();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') pvs_chat_reply(405, ['ok'=>false,'message'=>match ($leadLang) { 'en' => 'Method not allowed.', 'it' => 'Metodo non consentito.', default => 'Méthode non autorisée.' }]);

$input = Security::readJsonBody(32768);
if (!is_array($input)) pvs_chat_reply(400, ['ok'=>false,'message'=>match ($leadLang) { 'en' => 'Unreadable request. Please try again.', 'it' => 'Richiesta non leggibile. Riprova.', default => 'La demande est illisible. Réessayez.' }]);

$token = (string)($input['csrf'] ?? '');
if (empty($_SESSION['pvs_chat_csrf']) || !hash_equals((string)$_SESSION['pvs_chat_csrf'], $token)) {
  pvs_chat_reply(403, ['ok'=>false,'message'=>match ($leadLang) { 'en' => 'Your session has expired. Reload the page and try again.', 'it' => 'La sessione è scaduta. Ricarica la pagina e riprova.', default => 'Votre session a expiré. Rechargez la page puis réessayez.' }]);
}
if (!empty($input['website'])) pvs_chat_reply(200, ['ok'=>true,'message'=>match ($leadLang) { 'en' => 'Thank you.', 'it' => 'Grazie.', default => 'Merci.' }]);

$now = time();
$recent = array_values(array_filter($_SESSION['pvs_chat_submits'] ?? [], fn($t) => is_int($t) && $t > $now - 3600));
if (count($recent) >= 4 || !Security::rateLimit('chatbot-lead', 8, 3600)) pvs_chat_reply(429, ['ok'=>false,'message'=>match ($leadLang) { 'en' => 'Too many requests submitted. Please try again shortly.', 'it' => 'Troppe richieste inviate. Riprova tra qualche istante.', default => 'Trop de demandes ont été envoyées. Réessayez dans un moment.' }]);

$name  = trim((string)preg_replace('/[\r\n\x00-\x1F\x7F]+/u', ' ', (string)($input['name'] ?? '')));
$phone = trim((string)preg_replace('/[\r\n\x00-\x1F\x7F]+/u', ' ', (string)($input['phone'] ?? '')));
$email = trim((string)($input['email'] ?? ''));
$serviceCode = trim((string)($input['service'] ?? ''));
if ($serviceCode === '' || (!isset($services[$serviceCode]) && $serviceCode !== 'autre')) {
  $serviceCode = 'autre';
}
$contextNote = trim((string)preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]+/u', ' ', (string)($input['context'] ?? '')));
if (mb_strlen($contextNote) > 800) $contextNote = mb_substr($contextNote, 0, 800).'…';
$consent = !empty($input['consent']);

if ($name === '' || mb_strlen($name) > 190) pvs_chat_reply(422, ['ok'=>false,'message'=>match ($leadLang) { 'en' => 'Please enter your full name.', 'it' => 'Inserisci il tuo nome e cognome.', default => 'Veuillez renseigner votre nom et prénom.' }]);
if ($phone === '' || mb_strlen($phone) > 50) pvs_chat_reply(422, ['ok'=>false,'message'=>match ($leadLang) { 'en' => 'Please enter a valid phone number.', 'it' => 'Inserisci un numero di telefono valido.', default => 'Veuillez renseigner un numéro de téléphone valide.' }]);
if (mb_strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) pvs_chat_reply(422, ['ok'=>false,'message'=>match ($leadLang) { 'en' => 'Please enter a valid email address.', 'it' => 'Inserisci un indirizzo email valido.', default => 'Veuillez saisir une adresse e-mail valide.' }]);
if (!$consent) pvs_chat_reply(422, ['ok'=>false,'message'=>match ($leadLang) { 'en' => 'Your consent is required to process your request.', 'it' => 'Il tuo consenso è necessario per elaborare la richiesta.', default => 'Votre accord est nécessaire pour traiter votre demande.' }]);

if (!function_exists('cms_db_enabled') || !cms_db_enabled()) {
  pvs_chat_reply(503, ['ok'=>false,'message'=>match ($leadLang) { 'en' => 'Database is temporarily unavailable. You can email us at '.MAIL.'.', 'it' => 'Il database è temporaneamente non disponibile. Puoi scriverci a '.MAIL.'.', default => 'La base de données n’est pas encore configurée. Vous pouvez nous écrire à '.MAIL.'.' }]);
}

$serviceName = isset($services[$serviceCode]) ? (string)$services[$serviceCode][0] : 'Projet sur mesure / Conseil général';
$offers = [];
if (isset($tarifs[$serviceCode][1])) {
  foreach ($tarifs[$serviceCode][1] as $offer) {
    if (isset($offer[0], $offer[1])) {
      $offers[] = (string)$offer[0].' : à partir de '.number_format((float)$offer[1], 0, ',', ' ').' € HT'.(string)($tarifs[$serviceCode][0] ?? '');
    }
  }
}

$summary = "Demande de rendez-vous via l’assistant hybride (Guidé + IA) du site.\nService concerné : {$serviceName}";
if ($offers) {
  $summary .= "\nOffres indicatives : ".implode(' ; ', $offers);
}
if ($contextNote !== '') {
  $summary .= "\nQuestions / contexte de la conversation :\n".$contextNote;
}
$summary .= "\nLe visiteur souhaite être recontacté par un expert.";

$subjectText = 'Rendez-vous demandé : '.$serviceName;
$recipient = defined('MAIL') && MAIL !== '' ? MAIL : 'contact@primevisionsolutions.fr';

try {
  $db = Database::connection();
  $stmt = $db->prepare('INSERT INTO contact_requests (name,email,phone,company,subject,message,service_code,status,consent_at) VALUES (:name,:email,:phone,NULL,:subject,:message,:service,:status,NOW())');
  $stmt->execute([
    'name'    => $name,
    'email'   => $email,
    'phone'   => $phone,
    'subject' => $subjectText,
    'message' => $summary,
    'service' => $serviceCode,
    'status'  => 'new',
  ]);
} catch (Throwable $e) {
  error_log('PVS chatbot lead DB insert failed: '.$e->getMessage());
  pvs_chat_reply(500, ['ok'=>false,'message'=>match ($leadLang) { 'en' => 'Your request could not be saved. Please try again or email us at '.$recipient.'.', 'it' => 'Impossibile salvare la richiesta. Riprova oppure scrivici a '.$recipient.'.', default => 'Votre demande n’a pas pu être enregistrée. Réessayez ou écrivez-nous à '.$recipient.'.' }]);
}

$clean = static fn(string $s): string => str_replace(["\r", "\n"], ' ', $s);
$body = "Nouvelle demande de rendez-vous via l’assistant Prime Vision Solutions\n\n"
      . "Nom et prénom : ".$clean($name)."\n"
      . "Téléphone : ".$clean($phone)."\n"
      . "E-mail : ".$clean($email)."\n"
      . "Service : ".$clean($serviceName)."\n\n"
      . $summary."\n\nConsentement donné le : ".date('Y-m-d H:i:s');
$safeRecip = Security::cleanEmailHeader($recipient);
$safeReply = Security::cleanEmailHeader($email);
$subject   = function_exists('mb_encode_mimeheader') ? mb_encode_mimeheader(Security::cleanEmailHeader($subjectText), 'UTF-8') : Security::cleanEmailHeader($subjectText);
$headers   = "From: Prime Vision Solutions <".$safeRecip.">\r\nReply-To: ".$safeReply."\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8";
$mailSent  = @mail($safeRecip, $subject, $body, $headers);

$_SESSION['pvs_chat_submits'] = array_merge($recent, [$now]);
$_SESSION['pvs_chat_csrf'] = bin2hex(random_bytes(32));
if (!$mailSent) error_log('PVS chatbot: lead saved in database but mail() failed.');

pvs_chat_reply(200, [
  'ok'        => true,
  'mail_sent' => $mailSent,
  'next_csrf' => $_SESSION['pvs_chat_csrf'],
  'message'   => match ($leadLang) {
    'en' => 'Thank you! Your request has been saved. A Prime Vision Solutions specialist will get back to you very soon.',
    'it' => 'Grazie! La tua richiesta è stata salvata. Uno specialista Prime Vision Solutions ti ricontatterà molto presto.',
    default => ($mailSent
      ? 'Merci ! Votre demande est bien enregistrée. Un expert Prime Vision Solutions vous recontactera très vite.'
      : 'Merci ! Votre demande a bien été enregistrée dans notre espace. Notre équipe vous recontactera très vite.'),
  },
]);
