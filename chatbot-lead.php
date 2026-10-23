<?php
declare(strict_types=1);
require_once __DIR__.'/includes/session.php';
pvs_session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
function pvs_chat_reply(int $status, array $data): never { http_response_code($status); echo json_encode($data, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') pvs_chat_reply(405, ['ok'=>false,'message'=>'Méthode non autorisée.']);
require_once __DIR__.'/includes/config.php';
$raw = file_get_contents('php://input');
$input = json_decode($raw ?: '', true);
if (!is_array($input)) pvs_chat_reply(400, ['ok'=>false,'message'=>'La demande est illisible. Réessayez.']);
$token = (string)($input['csrf'] ?? '');
if (empty($_SESSION['pvs_chat_csrf']) || !hash_equals((string)$_SESSION['pvs_chat_csrf'], $token)) pvs_chat_reply(403, ['ok'=>false,'message'=>'Votre session a expiré. Fermez puis rouvrez l’assistant.']);
if (!empty($input['website'])) pvs_chat_reply(200, ['ok'=>true,'message'=>'Merci.']);
$now = time();
$recent = array_values(array_filter($_SESSION['pvs_chat_submits'] ?? [], fn($t) => is_int($t) && $t > $now - 3600));
if (count($recent) >= 4) pvs_chat_reply(429, ['ok'=>false,'message'=>'Trop de demandes ont été envoyées. Réessayez dans un moment.']);
$name = trim(preg_replace('/[\r\n\x00-\x1F\x7F]+/u', ' ', (string)($input['name'] ?? '')));
$phone = trim(preg_replace('/[\r\n\x00-\x1F\x7F]+/u', ' ', (string)($input['phone'] ?? '')));
$email = trim((string)($input['email'] ?? ''));
$serviceCode = trim((string)($input['service'] ?? ''));
$consent = !empty($input['consent']);
if ($name === '' || mb_strlen($name) > 190) pvs_chat_reply(422, ['ok'=>false,'message'=>'Veuillez renseigner votre nom et prénom.']);
if ($phone === '' || mb_strlen($phone) > 50) pvs_chat_reply(422, ['ok'=>false,'message'=>'Veuillez renseigner un numéro de téléphone valide.']);
if (mb_strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) pvs_chat_reply(422, ['ok'=>false,'message'=>'Veuillez saisir une adresse e-mail valide.']);
if (!isset($services[$serviceCode])) pvs_chat_reply(422, ['ok'=>false,'message'=>'Choisissez un service dans la liste.']);
if (!$consent) pvs_chat_reply(422, ['ok'=>false,'message'=>'Votre accord est nécessaire pour traiter votre demande.']);
if (!function_exists('cms_db_enabled') || !cms_db_enabled()) pvs_chat_reply(503, ['ok'=>false,'message'=>'La base de données n’est pas encore configurée. Vous pouvez nous écrire à contact@primevisionsolutions.fr.']);
$serviceName = (string)$services[$serviceCode][0];
$offers = [];
foreach (($tarifs[$serviceCode][1] ?? []) as $offer) {
    if (isset($offer[0], $offer[1])) $offers[] = (string)$offer[0].' : à partir de '.number_format((float)$offer[1], 0, ',', ' ').' € HT'.(string)($tarifs[$serviceCode][0] ?? '');
}
$summary = "Demande de rendez-vous via l’assistant guidé du site.\nService choisi : {$serviceName}\nOffres indicatives : ".implode(' ; ', $offers)."\nLe visiteur souhaite être recontacté pour un rendez-vous avec un expert.";
$subjectText = 'Rendez-vous demandé : '.$serviceName;
$recipient = 'contact@primevisionsolutions.fr';
try {
    $db = Database::connection();
    $stmt = $db->prepare('INSERT INTO contact_requests (name,email,phone,company,subject,message,service_code,status,consent_at) VALUES (:name,:email,:phone,NULL,:subject,:message,:service,:status,NOW())');
    $stmt->execute(['name'=>$name,'email'=>$email,'phone'=>$phone,'subject'=>$subjectText,'message'=>$summary,'service'=>$serviceCode,'status'=>'new']);
} catch (Throwable $e) {
    error_log('PVS chatbot lead DB insert failed: '.$e->getMessage());
    pvs_chat_reply(500, ['ok'=>false,'message'=>'Votre demande n’a pas pu être enregistrée. Réessayez ou écrivez-nous à contact@primevisionsolutions.fr.']);
}
$clean = static fn(string $s): string => str_replace(["\r", "\n"], ' ', $s);
$body = "Nouvelle demande de rendez-vous via le chatbot Prime Vision Solutions\n\nNom et prénom : ".$clean($name)."\nTéléphone : ".$clean($phone)."\nE-mail : ".$clean($email)."\nService : ".$clean($serviceName)."\n\n".$summary."\n\nConsentement donné le : ".date('Y-m-d H:i:s');
$subject = function_exists('mb_encode_mimeheader') ? mb_encode_mimeheader($subjectText, 'UTF-8') : $subjectText;
$headers = "From: Prime Vision Solutions <contact@primevisionsolutions.fr>\r\nReply-To: ".$clean($email)."\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8";
$mailSent = @mail($recipient, $subject, $body, $headers);
$_SESSION['pvs_chat_submits'] = array_merge($recent, [$now]);
$_SESSION['pvs_chat_csrf'] = bin2hex(random_bytes(32));
if (!$mailSent) error_log('PVS chatbot: lead saved in database but mail() failed.');
pvs_chat_reply(200, ['ok'=>true,'mail_sent'=>$mailSent,'message'=>$mailSent ? 'Merci ! Votre demande est enregistrée. Notre équipe vous recontactera pour organiser un rendez-vous.' : 'Merci ! Votre demande est enregistrée. L’e-mail de notification n’a pas pu être envoyé automatiquement ; notre équipe pourra retrouver votre demande dans le tableau de bord.']);
