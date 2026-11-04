<?php
declare(strict_types=1);

pvs_session_start();
require_once SRC_PATH.'/Cms/site-audit.php';
require_once SRC_PATH.'/Cms/pdf-audit.php';

$audPdfLang = pvs_current_lang();
if (!in_array($audPdfLang, ['en', 'it'], true)) $audPdfLang = 'fr';
$audPdfL = static fn(string $fr, string $en, string $it): string => match ($audPdfLang) {
  'en'    => $en,
  'it'    => $it,
  default => $fr,
};

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
  http_response_code(405);
  header('Content-Type: text/plain; charset=utf-8');
  echo $audPdfL('Méthode non autorisée.', 'Method not allowed.', 'Metodo non consentito.');
  exit;
}

$maxPdfBody = 262144;
$input = null;
if (isset($_POST['payload']) && is_string($_POST['payload']) && strlen($_POST['payload']) <= $maxPdfBody) {
  $input = json_decode($_POST['payload'], true, 24);
} else {
  $raw = file_get_contents('php://input', false, null, 0, $maxPdfBody + 1);
  if (is_string($raw) && $raw !== '' && strlen($raw) <= $maxPdfBody) {
    $input = json_decode($raw, true, 24);
    if (!is_array($input)) {
      $parsedForm = [];
      parse_str($raw, $parsedForm);
      if (isset($parsedForm['payload']) && is_string($parsedForm['payload'])) {
        $input = json_decode($parsedForm['payload'], true, 24);
        if (!isset($_POST['csrf']) && isset($parsedForm['csrf'])) {
          $_POST['csrf'] = (string)$parsedForm['csrf'];
        }
      }
    }
  }
}

if (is_array($input['report'] ?? null) && in_array($input['report']['lang'] ?? '', ['fr', 'en', 'it'], true)) {
  $audPdfLang = (string)$input['report']['lang'];
}

if (!Security::rateLimit('audit-pdf', 25, 600)) {
  http_response_code(429);
  header('Content-Type: text/plain; charset=utf-8');
  echo $audPdfL('Trop de téléchargements rapprochés. Patientez un instant.', 'Too many rapid downloads. Please wait a moment.', 'Troppi download ravvicinati. Attendi un istante.');
  exit;
}

if (!is_array($input)) {
  http_response_code(400);
  header('Content-Type: text/plain; charset=utf-8');
  echo $audPdfL('Requête PDF invalide.', 'Invalid PDF request.', 'Richiesta PDF non valida.');
  exit;
}

$token = (string)($input['csrf'] ?? ($_POST['csrf'] ?? ''));
if (empty($_SESSION['pvs_audit_csrf']) || !hash_equals((string)$_SESSION['pvs_audit_csrf'], $token)) {
  http_response_code(403);
  header('Content-Type: text/plain; charset=utf-8');
  echo $audPdfL('Session expirée. Veuillez recharger la page d’audit.', 'Session expired. Please reload the audit page.', 'Sessione scaduta. Ricarica la pagina di audit.');
  exit;
}

$report = is_array($input['report'] ?? null) ? $input['report'] : null;
$sig    = (string)($input['sig'] ?? '');

if ($report === null || !pvs_audit_verify($report, $sig)) {
  http_response_code(403);
  header('Content-Type: text/plain; charset=utf-8');
  echo $audPdfL('Signature du rapport invalide ou expirée. Veuillez relancer l’audit.', 'Invalid or expired report signature. Please run the audit again.', 'Firma del report non valida o scaduta. Riavvia l’audit.');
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
$filename  = match ($audPdfLang) {
  'en'    => 'Web-Audit-Prime-Vision-Solutions-'.$hostSlug.'-'.$refSlug.'.pdf',
  'it'    => 'Report-Audit-Web-Prime-Vision-Solutions-'.$hostSlug.'-'.$refSlug.'.pdf',
  default => 'Audit-Web-Prime-Vision-Solutions-'.$hostSlug.'-'.$refSlug.'.pdf',
};

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="'.$filename.'"');
header('Content-Length: '.strlen($pdfBinary));
header('Cache-Control: private, no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');

echo $pdfBinary;
exit;
