<?php
declare(strict_types=1);

pvs_session_start();
require_once SRC_PATH.'/Cms/site-audit.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');

function pvs_audit_json(int $status, array $payload): never {
  http_response_code($status);
  echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  exit;
}

$audRunLang = pvs_current_lang();
if (!in_array($audRunLang, ['en', 'it'], true)) $audRunLang = 'fr';
$audRunL = static fn(string $fr, string $en, string $it, ?string $lg = null): string => match ($lg ?? $audRunLang) {
  'en'    => $en,
  'it'    => $it,
  default => $fr,
};

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
  pvs_audit_json(405, ['ok' => false, 'message' => $audRunL('Méthode non autorisée.', 'Method not allowed.', 'Metodo non consentito.')]);
}

$input = Security::readJsonBody(8192);
if (!is_array($input)) {
  pvs_audit_json(400, ['ok' => false, 'message' => $audRunL('Requête d’audit invalide.', 'Invalid audit request.', 'Richiesta di audit non valida.')]);
}

$reqLang = isset($input['lang']) && in_array($input['lang'], ['fr', 'en', 'it'], true) ? (string)$input['lang'] : $audRunLang;

$token = (string)($input['csrf'] ?? '');
if (empty($_SESSION['pvs_audit_csrf']) || !hash_equals((string)$_SESSION['pvs_audit_csrf'], $token)) {
  pvs_audit_json(403, ['ok' => false, 'message' => $audRunL('Votre session a expiré. Rechargez la page puis relancez l’analyse.', 'Your session has expired. Reload the page and run the scan again.', 'La sessione è scaduta. Ricarica la pagina e riavvia l’analisi.', $reqLang)]);
}

$urlInput = trim((string)($input['url'] ?? ''));
if (mb_strlen($urlInput, 'UTF-8') > 400) {
  pvs_audit_json(422, ['ok' => false, 'message' => $audRunL('Adresse web trop longue.', 'URL is too long.', 'Indirizzo web troppo lungo.', $reqLang)]);
}

$normCheck = pvs_audit_normalize_url($urlInput, $reqLang);
if (!$normCheck['ok']) {
  pvs_audit_json(422, ['ok' => false, 'message' => (string)$normCheck['error']]);
}

$clientIp = (string)($_SERVER['REMOTE_ADDR'] ?? '');
if (!pvs_audit_rate_allow($clientIp, 15, 300)) {
  pvs_audit_json(429, ['ok' => false, 'message' => $audRunL('Vous avez lancé beaucoup d’analyses consécutives. Patientez quelques instants avant de continuer.', 'You have run many consecutive scans. Please wait a moment before continuing.', 'Hai avviato molte analisi consecutive. Attendi qualche istante prima di continuare.', $reqLang)]);
}

$runServices = $services ?? [];
$runTarifs   = $tarifs ?? [];
if ($reqLang !== pvs_current_lang() && function_exists('pvs_localized_catalog')) {
  $cat = pvs_localized_catalog($reqLang, $runServices, $runTarifs);
  $runServices = $cat['services'];
  $runTarifs   = $cat['tarifs'];
}

$result = pvs_audit_analyze($urlInput, $runServices, $runTarifs, $slugs ?? [], 300, $reqLang);
if (!$result['ok']) {
  pvs_audit_json(422, ['ok' => false, 'message' => (string)($result['error'] ?? $audRunL('Analyse impossible sur cette adresse.', 'Unable to audit this URL.', 'Impossibile analizzare questo indirizzo.', $reqLang))]);
}

pvs_audit_json(200, [
  'ok'     => true,
  'report' => $result['report'],
  'sig'    => $result['sig'],
  'cached' => !empty($result['cached']),
]);
