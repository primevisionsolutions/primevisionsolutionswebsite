<?php
declare(strict_types=1);

pvs_session_start();
require_once SRC_PATH.'/Cms/site-audit.php';
require_once SRC_PATH.'/Cms/pdf-audit.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
  http_response_code(405);
  header('Content-Type: text/plain; charset=utf-8');
  echo 'Méthode non autorisée.';
  exit;
}

$input = null;
if (isset($_POST['payload']) && is_string($_POST['payload'])) {
  $input = json_decode($_POST['payload'], true);
} else {
  $raw = file_get_contents('php://input');
  $input = json_decode($raw ?: '', true);
  if (!is_array($input) && is_string($raw) && $raw !== '') {
    $parsedForm = [];
    parse_str($raw, $parsedForm);
    if (isset($parsedForm['payload']) && is_string($parsedForm['payload'])) {
      $input = json_decode($parsedForm['payload'], true);
      if (!isset($_POST['csrf']) && isset($parsedForm['csrf'])) {
        $_POST['csrf'] = (string)$parsedForm['csrf'];
      }
    }
  }
}

if (!is_array($input)) {
  http_response_code(400);
  header('Content-Type: text/plain; charset=utf-8');
  echo 'Requête PDF invalide.';
  exit;
}

$token = (string)($input['csrf'] ?? ($_POST['csrf'] ?? ''));
if (empty($_SESSION['pvs_audit_csrf']) || !hash_equals((string)$_SESSION['pvs_audit_csrf'], $token)) {
  http_response_code(403);
  header('Content-Type: text/plain; charset=utf-8');
  echo 'Session expirée. Veuillez recharger la page d’audit.';
  exit;
}

$report = is_array($input['report'] ?? null) ? $input['report'] : null;
$sig    = (string)($input['sig'] ?? '');

if ($report === null || !pvs_audit_verify($report, $sig)) {
  http_response_code(403);
  header('Content-Type: text/plain; charset=utf-8');
  echo 'Signature du rapport invalide ou expirée. Veuillez relancer l’audit.';
  exit;
}

$cleanOne = static fn(string $s): string => trim((string)preg_replace('/[\r\n\x00-\x1F\x7F]+/u', ' ', $s));
$client = [
  'name'    => mb_substr($cleanOne((string)($input['name'] ?? '')), 0, 120, 'UTF-8'),
  'company' => mb_substr($cleanOne((string)($input['company'] ?? '')), 0, 120, 'UTF-8'),
  'email'   => mb_substr($cleanOne((string)($input['email'] ?? '')), 0, 160, 'UTF-8'),
];

$pdfBinary = pvs_pdf_build_audit($report, $client);
$hostSlug  = preg_replace('/[^a-z0-9\-]+/i', '-', (string)($report['host'] ?? 'site')) ?: 'site';
$refSlug   = preg_replace('/[^A-Z0-9\-]+/', '', (string)($report['ref'] ?? 'AUD')) ?: 'AUD';
$filename  = 'Audit-Web-Prime-Vision-Solutions-'.$hostSlug.'-'.$refSlug.'.pdf';

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="'.$filename.'"');
header('Content-Length: '.strlen($pdfBinary));
header('Cache-Control: private, no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');

echo $pdfBinary;
exit;
