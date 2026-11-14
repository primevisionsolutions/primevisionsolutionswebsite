<?php
declare(strict_types=1);

pvs_session_start();
require_once SRC_PATH.'/Cms/chatbot-rag.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');

function pvs_ask_reply(int $status, array $data): never {
  http_response_code($status);
  echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  exit;
}

$askLang = pvs_current_lang();
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && ($_GET['a'] ?? '') === 'csrf') {
  if (empty($_SESSION['pvs_chat_csrf'])) {
    $_SESSION['pvs_chat_csrf'] = bin2hex(random_bytes(32));
  }
  pvs_ask_reply(200, ['ok' => true, 'csrf' => (string)$_SESSION['pvs_chat_csrf']]);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  pvs_ask_reply(405, ['ok' => false, 'message' => match ($askLang) { 'en' => 'Method not allowed.', 'it' => 'Metodo non consentito.', default => 'Méthode non autorisée.' }]);
}

$input = Security::readJsonBody(8192);
if (!is_array($input)) {
  pvs_ask_reply(400, ['ok' => false, 'message' => match ($askLang) { 'en' => 'Invalid request.', 'it' => 'Richiesta non valida.', default => 'Requête invalide.' }]);
}

$token = (string)($input['csrf'] ?? '');
if (empty($_SESSION['pvs_chat_csrf']) || !hash_equals((string)$_SESSION['pvs_chat_csrf'], $token)) {
  pvs_ask_reply(403, ['ok' => false, 'message' => match ($askLang) { 'en' => 'Session expired. Reload the page to continue.', 'it' => 'Sessione scaduta. Ricarica la pagina per continuare.', default => 'Session expirée. Rechargez la page pour continuer.' }]);
}

// Protection anti-rafale souple (35 messages / minute par session, 50 / minute par IP, 0 facturation).
$now = time();
$burst = array_values(array_filter($_SESSION['pvs_chat_asks'] ?? [], fn($t) => is_int($t) && $t > $now - 60));
if (count($burst) >= 35 || !Security::rateLimit('chatbot-ask', 50, 60)) {
  pvs_ask_reply(429, ['ok' => false, 'message' => match ($askLang) {
    'en' => 'You are sending messages very quickly: please wait a few seconds before asking your next question.',
    'it' => 'Stai inviando messaggi molto rapidamente: attendi qualche secondo prima della prossima domanda.',
    default => 'Vous envoyez des messages très vite : patientez quelques secondes avant la prochaine question.',
  }]);
}
$_SESSION['pvs_chat_asks'] = array_merge($burst, [$now]);

$question = trim((string)preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string)($input['question'] ?? '')));
if ($question === '') {
  pvs_ask_reply(422, ['ok' => false, 'message' => match ($askLang) {
    'en' => 'Please type a question so I can answer you.',
    'it' => 'Scrivi una domanda per permettermi di risponderti.',
    default => 'Écrivez une question pour que je puisse vous répondre.',
  }]);
}
if (mb_strlen($question) > 400) {
  $question = mb_substr($question, 0, 400);
}

$ctxSvc = trim((string)($input['service'] ?? ''));
if ($ctxSvc !== '' && !isset($services[$ctxSvc])) {
  $ctxSvc = '';
}

$res = pvs_rag_answer($question, $ctxSvc !== '' ? $ctxSvc : null, $services, $slugs, $tarifs, $faq);

// Compatibilité sous-dossier local (Laragon PVS_BASE) sur les URL retournées en JSON
if (PVS_BASE !== '') {
  foreach ($res['cards'] as &$card) {
    if (isset($card['url']) && str_starts_with($card['url'], '/')) {
      $card['url'] = PVS_BASE.$card['url'];
    }
  }
  unset($card);
  foreach ($res['suggestions'] as &$sug) {
    if (($sug['action'] ?? '') === 'link' && isset($sug['value']) && str_starts_with($sug['value'], '/')) {
      $sug['value'] = PVS_BASE.$sug['value'];
    }
  }
  unset($sug);
}

pvs_ask_reply(200, $res);
