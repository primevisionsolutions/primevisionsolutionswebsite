<?php
declare(strict_types=1);

pvs_session_start();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');

function pvs_atelier_reply(int $status, array $data): never {
  http_response_code($status);
  echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  exit;
}

$atLang = pvs_current_lang();
if (!in_array($atLang, ['en', 'it'], true)) $atLang = 'fr';
$atL = static fn(string $fr, string $en, string $it): string => match ($atLang) {
  'en'    => $en,
  'it'    => $it,
  default => $fr,
};

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
  pvs_atelier_reply(405, ['ok' => false, 'message' => $atL('Méthode non autorisée.', 'Method not allowed.', 'Metodo non consentito.')]);
}

$input = Security::readJsonBody(65536);
if (!is_array($input)) {
  pvs_atelier_reply(400, ['ok' => false, 'message' => $atL('Données invalides.', 'Invalid payload.', 'Dati non validi.')]);
}

if (isset($input['lang']) && in_array($input['lang'], ['fr', 'en', 'it'], true)) {
  $atLang = (string)$input['lang'];
}

$token = (string)($input['csrf'] ?? '');
if (empty($_SESSION['pvs_atelier_csrf']) || !hash_equals((string)$_SESSION['pvs_atelier_csrf'], $token)) {
  pvs_atelier_reply(403, ['ok' => false, 'message' => $atL('Votre session a expiré. Rechargez la page puis réessayez.', 'Your session has expired. Reload the page and try again.', 'La sessione è scaduta. Ricarica la pagina e riprova.')]);
}

// Honeypot anti-spam
if (!empty($input['website'])) {
  pvs_atelier_reply(200, ['ok' => true, 'message' => $atL('Merci, votre demande a bien été enregistrée.', 'Thank you, your inquiry has been recorded.', 'Grazie, la tua richiesta è stata registrata.')]);
}

$now = time();
$recent = array_values(array_filter($_SESSION['pvs_atelier_leads'] ?? [], static fn($t) => is_int($t) && $t > $now - 3600));
if (count($recent) >= 8 || !Security::rateLimit('atelier-lead', 10, 3600)) {
  pvs_atelier_reply(429, ['ok' => false, 'message' => $atL('Trop de demandes envoyées récemment. Patientez quelques minutes.', 'Too many requests sent recently. Please wait a few minutes.', 'Troppe richieste inviate di recente. Attendi qualche minuto.')]);
}

$cleanOne = static fn(string $s): string => trim((string)preg_replace('/[\r\n\x00-\x1F\x7F]+/u', ' ', $s));
$source  = $cleanOne((string)($input['source'] ?? ''));
$name    = $cleanOne((string)($input['name'] ?? ''));
$company = $cleanOne((string)($input['company'] ?? ''));
$email   = trim((string)($input['email'] ?? ''));
$phone   = $cleanOne((string)($input['phone'] ?? ''));
$note    = trim((string)preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]+/u', ' ', str_replace("\r\n", "\n", (string)($input['note'] ?? ''))));
if (mb_strlen($note, 'UTF-8') > 1200) {
  $note = mb_substr($note, 0, 1200, 'UTF-8').'…';
}
$consent = !empty($input['consent']);

if (!in_array($source, ['demo_ia', 'style_config', 'mobile_sim'], true)) {
  pvs_atelier_reply(400, ['ok' => false, 'message' => $atL('Source d’outil inconnue.', 'Unknown tool source.', 'Sorgente strumento sconosciuta.')]);
}
if ($name === '' || mb_strlen($name, 'UTF-8') > 190) {
  pvs_atelier_reply(422, ['ok' => false, 'field' => 'name', 'message' => $atL('Veuillez indiquer votre nom et prénom.', 'Please enter your full name.', 'Inserisci il tuo nome e cognome.')]);
}
if (mb_strlen($email, 'UTF-8') > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
  pvs_atelier_reply(422, ['ok' => false, 'field' => 'email', 'message' => $atL('Veuillez saisir une adresse e-mail valide.', 'Please enter a valid email address.', 'Inserisci un indirizzo e-mail valido.')]);
}
if ($phone !== '' && !preg_match('/^[0-9 +().\-]{6,30}$/', $phone)) {
  pvs_atelier_reply(422, ['ok' => false, 'field' => 'phone', 'message' => $atL('Veuillez saisir un numéro de téléphone valide.', 'Please enter a valid phone number.', 'Inserisci un numero di telefono valido.')]);
}
if (mb_strlen($company, 'UTF-8') > 190) {
  pvs_atelier_reply(422, ['ok' => false, 'field' => 'company', 'message' => $atL('Le nom de l’entreprise est trop long.', 'Company name is too long.', 'Il nome dell’azienda è troppo lungo.')]);
}
if (!$consent) {
  pvs_atelier_reply(422, ['ok' => false, 'field' => 'consent', 'message' => $atL('Veuillez accepter d’être recontacté pour recevoir votre proposition.', 'Please agree to be contacted to receive your proposal.', 'Accetta di essere ricontattato per ricevere la tua proposta.')]);
}

$cfg = is_array($input['config'] ?? null) ? $input['config'] : [];
$randCode = strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));

if ($source === 'demo_ia') {
  $ref         = 'IA-'.date('Ymd').'-'.$randCode;
  $serviceCode = 'ai';
  $sectorLabel = mb_substr($cleanOne((string)($cfg['sector_label'] ?? 'Chatbot métier sur mesure')), 0, 120, 'UTF-8');
  $botGoal     = mb_substr($cleanOne((string)($cfg['goal'] ?? 'Qualification de prospects & réponses 24h/24')), 0, 180, 'UTF-8');
  $sampleFlow  = mb_substr($cleanOne((string)($cfg['captured_summary'] ?? '')), 0, 400, 'UTF-8');
  $channels    = mb_substr($cleanOne((string)($cfg['channels'] ?? 'Site internet')), 0, 140, 'UTF-8');

  $subjectText = 'Démo Chatbot Métier ('.$ref.') — '.$sectorLabel;
  $lines = [
    '=== DEMANDE ISSUE DU BAC À SABLE CHATBOT MÉTIER ('.$ref.') ===',
    'Secteur testé : '.$sectorLabel,
    'Objectif principal : '.$botGoal,
    'Canaux souhaités : '.$channels,
  ];
  if ($sampleFlow !== '') {
    $lines[] = 'Exemple de qualification testée en direct : '.$sampleFlow;
  }
  if ($note !== '') {
    $lines[] = '';
    $lines[] = 'Précisions du dirigeant :';
    $lines[] = $note;
  }
  $summaryText = implode("\n", $lines);
  $confirmMsg  = $atL(
    'Votre projet d’assistant IA métier ('.$ref.') a bien été transmis ! Un expert Prime Vision Solutions vous recontactera sous 24 h ouvrées avec une proposition adaptée à votre secteur.',
    'Your custom AI assistant brief ('.$ref.') has been sent! A Prime Vision Solutions specialist will reply within 24 business hours with a tailored proposal.',
    'Il brief del tuo assistente IA su misura ('.$ref.') è stato inviato! Uno specialista Prime Vision Solutions ti risponderà entro 24 ore lavorative con una proposta calibrata sul tuo settore.'
  );
} elseif ($source === 'mobile_sim') {
  $ref          = 'MOB-'.date('Ymd').'-'.$randCode;
  $serviceCode  = 'mobile';
  $appName      = mb_substr($cleanOne((string)($cfg['app_name'] ?? 'Mon Application Mobile')), 0, 120, 'UTF-8');
  $platformLbl  = mb_substr($cleanOne((string)($cfg['platform_label'] ?? 'Cross-plateforme iOS + Android (Flutter / React Native)')), 0, 140, 'UTF-8');
  $typeLbl      = mb_substr($cleanOne((string)($cfg['type_label'] ?? 'Réservation & Services')), 0, 120, 'UTF-8');
  $accentLbl    = mb_substr($cleanOne((string)($cfg['accent_label'] ?? 'Bleu Prime (#0B5CFF)')), 0, 80, 'UTF-8');
  $themeLbl     = mb_substr($cleanOne((string)($cfg['theme_label'] ?? 'Mode Clair')), 0, 60, 'UTF-8');
  $screensCnt   = max(4, min(35, (int)($cfg['screens'] ?? 10)));
  $budgetEst    = mb_substr($cleanOne((string)($cfg['budget_estimate'] ?? '')), 0, 120, 'UTF-8');
  $delayEst     = mb_substr($cleanOne((string)($cfg['delay_estimate'] ?? '')), 0, 80, 'UTF-8');

  $rawMods   = is_array($cfg['modules'] ?? null) ? $cfg['modules'] : [];
  $cleanMods = [];
  foreach (array_slice($rawMods, 0, 14) as $mItem) {
    $mStr = mb_substr($cleanOne((string)$mItem), 0, 100, 'UTF-8');
    if ($mStr !== '') $cleanMods[] = $mStr;
  }

  $subjectText = 'Simulateur App Mobile ('.$ref.') — '.$platformLbl.' · '.$typeLbl;
  $lines = [
    '=== SIMULATION D’APPLICATION MOBILE iOS / ANDROID ('.$ref.') ===',
    'Nom du projet mobile : '.$appName,
    'Plateforme & technologie : '.$platformLbl,
    'Typologie d’application : '.$typeLbl,
    'Volume estimé : '.$screensCnt.' écrans mobiles clés',
    'Identité d’interface : '.$accentLbl.' · '.$themeLbl,
  ];
  if ($cleanMods) {
    $lines[] = 'Fonctionnalités & stores activés : '.implode(', ', $cleanMods);
  }
  if ($budgetEst !== '') {
    $lines[] = 'Estimation budgétaire affichée : '.$budgetEst;
  }
  if ($delayEst !== '') {
    $lines[] = 'Planning indicatif affiché : '.$delayEst;
  }
  if ($note !== '') {
    $lines[] = '';
    $lines[] = 'Précisions du porteur de projet :';
    $lines[] = $note;
  }
  $summaryText = implode("\n", $lines);
  $confirmMsg  = $atL(
    'Votre cahier des charges mobile et votre estimation ('.$ref.') ont bien été transmis ! Notre équipe vous recontactera sous 24 h ouvrées avec un chiffrage écrit détaillé.',
    'Your mobile app configuration and estimate ('.$ref.') have been sent! Our team will reply within 24 business hours with a detailed written quote.',
    'La configurazione della tua app mobile e la stima ('.$ref.') sono state inviate! Il nostro team ti risponderà entro 24 ore lavorative con un preventivo scritto dettagliato.'
  );
} else {
  $ref         = 'STY-'.date('Ymd').'-'.$randCode;
  $projType    = $cleanOne((string)($cfg['project_type'] ?? 'web'));
  $serviceCode = in_array($projType, ['web', 'shop', 'app', 'ux'], true) ? $projType : 'web';
  $sectorLbl   = mb_substr($cleanOne((string)($cfg['sector_label'] ?? '')), 0, 120, 'UTF-8');
  $moodLabel   = mb_substr($cleanOne((string)($cfg['mood_label'] ?? 'Minimaliste & Épuré')), 0, 100, 'UTF-8');
  $paletteLbl  = mb_substr($cleanOne((string)($cfg['palette_label'] ?? 'Bleu Prime')), 0, 100, 'UTF-8');
  $paletteHex  = mb_substr($cleanOne((string)($cfg['palette_hex'] ?? '#0B5CFF')), 0, 60, 'UTF-8');
  $fontLbl     = mb_substr($cleanOne((string)($cfg['font_label'] ?? 'Moderne Géométrique')), 0, 100, 'UTF-8');
  $headerLbl   = mb_substr($cleanOne((string)($cfg['header_label'] ?? 'Barre flottante Glass')), 0, 100, 'UTF-8');
  $layoutLbl   = mb_substr($cleanOne((string)($cfg['layout_label'] ?? 'Split Texte + Photo HD')), 0, 100, 'UTF-8');
  $radiusLbl   = mb_substr($cleanOne((string)($cfg['radius_label'] ?? 'Arrondi doux')), 0, 100, 'UTF-8');
  $brandPreview= mb_substr($cleanOne((string)($cfg['brand_preview'] ?? '')), 0, 120, 'UTF-8');

  $rawFeatures = is_array($cfg['features'] ?? null) ? $cfg['features'] : [];
  $cleanFeats  = [];
  foreach (array_slice($rawFeatures, 0, 12) as $fItem) {
    $fStr = mb_substr($cleanOne((string)$fItem), 0, 90, 'UTF-8');
    if ($fStr !== '') {
      $cleanFeats[] = $fStr;
    }
  }

  $subjectText = 'Configurateur de Style ('.$ref.') — '.$moodLabel.' · '.$paletteLbl;
  $lines = [
    '=== CONFIGURATION VISUELLE & FONCTIONNELLE DE FUTUR SITE ('.$ref.') ===',
  ];
  if ($sectorLbl !== '') {
    $lines[] = 'Profil d’activité : '.$sectorLbl;
  }
  if ($brandPreview !== '') {
    $lines[] = 'Nom affiché sur la maquette : '.$brandPreview;
  }
  $lines[] = 'Ambiance choisie : '.$moodLabel;
  $lines[] = 'Palette de couleurs : '.$paletteLbl.' ('.$paletteHex.')';
  $lines[] = 'Typographie : '.$fontLbl;
  $lines[] = 'Style d’en-tête & navigation : '.$headerLbl;
  $lines[] = 'Mise en page Hero : '.$layoutLbl;
  $lines[] = 'Style des boutons & cartes : '.$radiusLbl;
  if ($cleanFeats) {
    $lines[] = 'Fonctionnalités souhaitées sur le site : '.implode(', ', $cleanFeats);
  }
  if ($note !== '') {
    $lines[] = '';
    $lines[] = 'Message / inspirations complémentaires :';
    $lines[] = $note;
  }
  $summaryText = implode("\n", $lines);
  $confirmMsg  = $atL(
    'Votre direction artistique et vos options fonctionnelles ('.$ref.') ont bien été jointes à votre demande de devis ! Notre équipe vous recontactera sous 24 h ouvrées.',
    'Your visual direction and selected features ('.$ref.') have been attached to your quote inquiry! Our team will reply within 24 business hours.',
    'La direzione visiva e le funzionalità selezionate ('.$ref.') sono state allegate alla tua richiesta di preventivo! Il nostro team ti risponderà entro 24 ore lavorative.'
  );
}

$recipient  = defined('MAIL') && MAIL !== '' ? MAIL : 'contact@primevisionsolutions.fr';
$dbOn       = function_exists('cms_db_enabled') && cms_db_enabled();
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
      'service' => $serviceCode,
      'status'  => 'new',
    ]);
    $storedInDb = true;
  } catch (Throwable $e) {
    error_log('PVS atelier lead DB insert failed: '.$e->getMessage());
    pvs_atelier_reply(500, ['ok' => false, 'message' => $atL('Impossible d’enregistrer votre demande pour le moment. Vous pouvez nous écrire directement à '.$recipient.'.', 'Could not save your inquiry right now. You can email us directly at '.$recipient.'.', 'Impossibile salvare la richiesta al momento. Puoi scriverci direttamente a '.$recipient.'.')]);
  }
}

$mailBody = "Nouvelle demande qualifiée depuis les Démos Interactives Prime Vision Solutions\n\n"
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
  pvs_atelier_reply(503, ['ok' => false, 'message' => $atL('Envoi indisponible hors-ligne sans base MySQL active.', 'Submission unavailable offline without an active database.', 'Invio non disponibile offline senza database MySQL attivo.')]);
}

$_SESSION['pvs_atelier_leads'] = array_merge($recent, [$now]);

pvs_atelier_reply(200, [
  'ok'        => true,
  'ref'       => $ref,
  'stored_db' => $storedInDb,
  'mail_sent' => $mailSent,
  'message'   => $confirmMsg,
]);
