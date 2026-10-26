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

$isEnRun = pvs_current_lang() === 'en';
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
  pvs_audit_json(405, ['ok' => false, 'message' => $isEnRun ? 'Method not allowed.' : 'Méthode non autorisée.']);
}

$input = Security::readJsonBody(8192);
if (!is_array($input)) {
  pvs_audit_json(400, ['ok' => false, 'message' => $isEnRun ? 'Invalid audit request.' : 'Requête d’audit invalide.']);
}

$reqLang = (($input['lang'] ?? '') === 'en' || $isEnRun) ? 'en' : 'fr';
$isEnRun = ($reqLang === 'en');

$token = (string)($input['csrf'] ?? '');
if (empty($_SESSION['pvs_audit_csrf']) || !hash_equals((string)$_SESSION['pvs_audit_csrf'], $token)) {
  pvs_audit_json(403, ['ok' => false, 'message' => $isEnRun ? 'Your session has expired. Reload the page and run the scan again.' : 'Votre session a expiré. Rechargez la page puis relancez l’analyse.']);
}

$urlInput = trim((string)($input['url'] ?? ''));
if (mb_strlen($urlInput, 'UTF-8') > 400) {
  pvs_audit_json(422, ['ok' => false, 'message' => $isEnRun ? 'URL is too long.' : 'Adresse web trop longue.']);
}

$normCheck = pvs_audit_normalize_url($urlInput, $reqLang);
if (!$normCheck['ok']) {
  pvs_audit_json(422, ['ok' => false, 'message' => (string)$normCheck['error']]);
}

$clientIp = (string)($_SERVER['REMOTE_ADDR'] ?? '');
if (!pvs_audit_rate_allow($clientIp, 15, 300)) {
  pvs_audit_json(429, ['ok' => false, 'message' => $isEnRun ? 'You have run many consecutive scans. Please wait a moment before continuing.' : 'Vous avez lancé beaucoup d’analyses consécutives. Patientez quelques instants avant de continuer.']);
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
  pvs_audit_json(422, ['ok' => false, 'message' => (string)($result['error'] ?? ($isEnRun ? 'Unable to audit this URL.' : 'Analyse impossible sur cette adresse.'))]);
}

pvs_audit_json(200, [
  'ok'     => true,
  'report' => $result['report'],
  'sig'    => $result['sig'],
  'cached' => !empty($result['cached']),
]);
