<?php
declare(strict_types=1);

pvs_session_start();
require_once SRC_PATH.'/Cms/simulator.php';
require_once SRC_PATH.'/Cms/pdf-quote.php';

$simPdfLang = pvs_current_lang();
$LSP = static fn(string $fr, string $en, string $it): string => match ($simPdfLang) {
  'en'    => $en,
  'it'    => $it,
  default => $fr,
};
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
  http_response_code(405);
  header('Content-Type: text/plain; charset=utf-8');
  echo $LSP('Méthode non autorisée.', 'Method not allowed.', 'Metodo non consentito.');
  exit;
}

// Accepte soit un envoi de formulaire classique (payload JSON dans $_POST['payload']), soit un corps JSON direct (plafond 128 Ko)
$maxSimPdfBody = 131072;
$input = null;
if (isset($_POST['payload']) && is_string($_POST['payload']) && strlen($_POST['payload']) <= $maxSimPdfBody) {
  $input = json_decode($_POST['payload'], true, 20);
} else {
  $raw = file_get_contents('php://input', false, null, 0, $maxSimPdfBody + 1);
  if (is_string($raw) && $raw !== '' && strlen($raw) <= $maxSimPdfBody) {
    $input = json_decode($raw, true, 20);
    if (!is_array($input)) {
      $parsedForm = [];
      parse_str($raw, $parsedForm);
      if (isset($parsedForm['payload']) && is_string($parsedForm['payload'])) {
        $input = json_decode($parsedForm['payload'], true, 20);
        if (!isset($_POST['csrf']) && isset($parsedForm['csrf'])) {
          $_POST['csrf'] = (string)$parsedForm['csrf'];
        }
      }
    }
  }
}

if (!is_array($input)) {
  http_response_code(400);
  header('Content-Type: text/plain; charset=utf-8');
  echo $LSP('Requête invalide.', 'Invalid request.', 'Richiesta non valida.');
  exit;
}

$token = (string)($input['csrf'] ?? ($_POST['csrf'] ?? ''));
if (empty($_SESSION['pvs_sim_csrf']) || !hash_equals((string)$_SESSION['pvs_sim_csrf'], $token)) {
  http_response_code(403);
  header('Content-Type: text/plain; charset=utf-8');
  echo $LSP('Session expirée. Veuillez recharger la page du simulateur.', 'Session expired. Please reload the estimator page.', 'Sessione scaduta. Ricarica la pagina del simulatore.');
  exit;
}

// Anti-abus souple (25 téléchargements PDF / 10 minutes par session et 35 / 10 min par IP)
$now = time();
$dl = array_values(array_filter($_SESSION['pvs_sim_pdfs'] ?? [], static fn($t) => is_int($t) && $t > $now - 600));
if (count($dl) >= 25 || !Security::rateLimit('simulateur-pdf', 35, 600)) {
  http_response_code(429);
  header('Content-Type: text/plain; charset=utf-8');
  echo $LSP('Trop de téléchargements rapprochés. Patientez un instant.', 'Too many rapid downloads. Please wait a moment.', 'Troppi download ravvicinati. Attendi un istante.');
  exit;
}
$_SESSION['pvs_sim_pdfs'] = array_merge($dl, [$now]);

$cleanOne = static fn(string $s): string => trim((string)preg_replace('/[\r\n\x00-\x1F\x7F]+/u', ' ', $s));
$configInput = is_array($input['config'] ?? null) ? $input['config'] : [];
$calc = pvs_sim_compute($configInput, $services, $tarifs, $slugs);

$rawRef = $cleanOne((string)($input['ref'] ?? ''));
$ref = preg_match('/^EST-\d{8}-[A-Z0-9]{4}$/', $rawRef)
  ? $rawRef
  : 'EST-'.date('Ymd').'-'.strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));

$client = [
  'name'    => mb_substr($cleanOne((string)($input['name'] ?? '')), 0, 120, 'UTF-8'),
  'company' => mb_substr($cleanOne((string)($input['company'] ?? '')), 0, 120, 'UTF-8'),
  'email'   => mb_substr($cleanOne((string)($input['email'] ?? '')), 0, 160, 'UTF-8'),
  'phone'   => mb_substr($cleanOne((string)($input['phone'] ?? '')), 0, 50, 'UTF-8'),
  'note'    => mb_substr($cleanOne((string)($input['note'] ?? '')), 0, 240, 'UTF-8'),
];

$company = [
  'name'      => defined('SITE') ? SITE : 'Prime Vision Solutions',
  'street'    => defined('ADDR_STREET') ? ADDR_STREET : '25 rue de Ponthieu',
  'city'      => defined('ADDR_CITY') ? ADDR_CITY : '75008 Paris, France',
  'email'     => defined('MAIL') ? MAIL : 'contact@primevisionsolutions.fr',
  'phone'     => defined('PHONE') ? PHONE : '',
  'logo_path' => PUBLIC_PATH.'/assets/img/logo-full-dark.png',
];

$pdfBinary = pvs_pdf_build_quote($calc, $client, $company, $ref);
$filename  = $LSP('Devis-Estimatif-Prime-Vision-Solutions-', 'Budget-Estimate-Prime-Vision-Solutions-', 'Preventivo-Estimativo-Prime-Vision-Solutions-').$ref.'.pdf';

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="'.$filename.'"');
header('Content-Length: '.strlen($pdfBinary));
header('Cache-Control: private, no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');

echo $pdfBinary;
exit;
