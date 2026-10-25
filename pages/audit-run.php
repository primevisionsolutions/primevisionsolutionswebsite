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

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
  pvs_audit_json(405, ['ok' => false, 'message' => 'Méthode non autorisée.']);
}

$raw = file_get_contents('php://input');
$input = json_decode($raw ?: '', true);
if (!is_array($input)) {
  pvs_audit_json(400, ['ok' => false, 'message' => 'Requête d’audit invalide.']);
}

$token = (string)($input['csrf'] ?? '');
if (empty($_SESSION['pvs_audit_csrf']) || !hash_equals((string)$_SESSION['pvs_audit_csrf'], $token)) {
  pvs_audit_json(403, ['ok' => false, 'message' => 'Votre session a expiré. Rechargez la page puis relancez l’analyse.']);
}

$urlInput = trim((string)($input['url'] ?? ''));
if (mb_strlen($urlInput, 'UTF-8') > 400) {
  pvs_audit_json(422, ['ok' => false, 'message' => 'Adresse web trop longue.']);
}

$normCheck = pvs_audit_normalize_url($urlInput);
if (!$normCheck['ok']) {
  pvs_audit_json(422, ['ok' => false, 'message' => (string)$normCheck['error']]);
}

// Limitation anti-abus par IP (15 analyses par tranche de 5 minutes, insensible au renouvellement de cookies)
$clientIp = (string)($_SERVER['REMOTE_ADDR'] ?? '');
if (!pvs_audit_rate_allow($clientIp, 15, 300)) {
  pvs_audit_json(429, ['ok' => false, 'message' => 'Vous avez lancé beaucoup d’analyses consécutives. Patientez quelques instants avant de continuer.']);
}

$result = pvs_audit_analyze($urlInput, $services ?? [], $tarifs ?? [], $slugs ?? [], 300);
if (!$result['ok']) {
  pvs_audit_json(422, ['ok' => false, 'message' => (string)($result['error'] ?? 'Analyse impossible sur cette adresse.')]);
}

pvs_audit_json(200, [
  'ok'     => true,
  'report' => $result['report'],
  'sig'    => $result['sig'],
  'cached' => !empty($result['cached']),
]);
