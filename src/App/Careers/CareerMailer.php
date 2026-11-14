<?php

declare(strict_types=1);

namespace App\Careers;

use App\Infrastructure\Security\Security;

require_once \dirname(__DIR__, 2).'/Cms/careers.php'; // constantes et façades historiques

/**
 * Bibliothèque migrée depuis src/Cms/careers.php (les fonctions historiques restent disponibles comme façades).
 */
final class CareerMailer
{
    public static function encodeHeaderUtf8(string $value): string
    {
        $clean = Security::cleanEmailHeader($value);
        if ($clean === '') {
            return '';
        }
        if (preg_match('/^[\x20-\x7E]+$/', $clean)) {
            return $clean;
        }
        return '=?UTF-8?B?'.base64_encode($clean).'?=';
    }

    /**
     * Envoie un e-mail MIME propre (multipart/alternative ou multipart/mixed avec pièce jointe).
     * @param array{name:string,mime:string,path:string}|null $attachment
     */
    public static function sendMimeMail(
        string $to,
        string $fromEmail,
        string $fromName,
        string $replyTo,
        string $subject,
        string $plainBody,
        string $htmlBody,
        ?array $attachment = null
    ): bool {
        $toClean   = Security::cleanEmailHeader($to);
        $fromClean = Security::cleanEmailHeader($fromEmail);
        $repClean  = Security::cleanEmailHeader($replyTo);
        if ($toClean === '' || $fromClean === '') {
            return false;
        }

        $encodedFromName = self::encodeHeaderUtf8($fromName);
        $encodedSubject  = self::encodeHeaderUtf8($subject);
        $altBoundary     = '=_PVS_ALT_'.bin2hex(random_bytes(10));

        $headers   = [];
        $headers[] = 'MIME-Version: 1.0';
        $headers[] = 'From: '.$encodedFromName.' <'.$fromClean.'>';
        if ($repClean !== '') {
            $headers[] = 'Reply-To: '.$repClean;
        }
        $headers[] = 'X-Mailer: PrimeVisionSolutions-Careers/2.0';

        $altPart  = '--'.$altBoundary."\r\n";
        $altPart .= "Content-Type: text/plain; charset=UTF-8\r\n";
        $altPart .= "Content-Transfer-Encoding: quoted-printable\r\n\r\n";
        $altPart .= quoted_printable_encode(str_replace(["\r\n", "\r"], "\n", $plainBody))."\r\n\r\n";
        $altPart .= '--'.$altBoundary."\r\n";
        $altPart .= "Content-Type: text/html; charset=UTF-8\r\n";
        $altPart .= "Content-Transfer-Encoding: quoted-printable\r\n\r\n";
        $altPart .= quoted_printable_encode(str_replace(["\r\n", "\r"], "\n", $htmlBody))."\r\n\r\n";
        $altPart .= '--'.$altBoundary.'--';

        if ($attachment && is_file($attachment['path']) && is_readable($attachment['path'])) {
            $mixBoundary = '=_PVS_MIX_'.bin2hex(random_bytes(10));
            $headers[]   = 'Content-Type: multipart/mixed; boundary="'.$mixBoundary.'"';
            $attName     = preg_replace('/[^a-zA-Z0-9._\-]/', '_', $attachment['name']) ?: 'CV.pdf';
            $attMime     = Security::cleanEmailHeader($attachment['mime']) ?: 'application/octet-stream';
            $attData     = chunk_split(base64_encode((string) file_get_contents($attachment['path'])));

            $body  = "This is a multi-part message in MIME format.\r\n\r\n";
            $body .= '--'.$mixBoundary."\r\n";
            $body .= 'Content-Type: multipart/alternative; boundary="'.$altBoundary.'"'."\r\n\r\n";
            $body .= $altPart."\r\n\r\n";
            $body .= '--'.$mixBoundary."\r\n";
            $body .= 'Content-Type: '.$attMime.'; name="'.$attName.'"'."\r\n";
            $body .= "Content-Transfer-Encoding: base64\r\n";
            $body .= 'Content-Disposition: attachment; filename="'.$attName.'"'."\r\n\r\n";
            $body .= $attData."\r\n";
            $body .= '--'.$mixBoundary."--\r\n";
        } else {
            $headers[] = 'Content-Type: multipart/alternative; boundary="'.$altBoundary.'"';
            $body      = $altPart."\r\n";
        }

        $rawHeaders = implode("\r\n", $headers);

        // Hook optionnel pour les tests automatisés sans serveur SMTP externe
        if (defined('PVS_CAPTURE_MAIL') && PVS_CAPTURE_MAIL === true) {
            $GLOBALS['PVS_MAIL_LOG']   = $GLOBALS['PVS_MAIL_LOG'] ?? [];
            $GLOBALS['PVS_MAIL_LOG'][] = [
                'to'         => $toClean,
                'from_email' => $fromClean,
                'from_name'  => $fromName,
                'reply_to'   => $repClean,
                'subject'    => $subject,
                'headers'    => $rawHeaders,
                'plain'      => $plainBody,
                'html'       => $htmlBody,
                'body_raw'   => $body,
                'has_cv'     => $attachment !== null,
            ];
            return true;
        }

        $extraParams = preg_match('/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/', $fromClean)
          ? '-f'.$fromClean
          : '';

        return $extraParams !== ''
          ? @mail($toClean, $encodedSubject, $body, $rawHeaders, $extraParams)
          : @mail($toClean, $encodedSubject, $body, $rawHeaders);
    }

    /**
     * Construit le gabarit HTML exécutif aux couleurs Prime Vision Solutions (#06122B / #0B5CFF / #00B8FF).
     */
    public static function emailShellHtml(string $preheader, string $badge, string $headline, string $subline, string $innerHtml, string $footerNote): string
    {
        $eSite   = htmlspecialchars(defined('SITE') ? SITE : 'Prime Vision Solutions', ENT_QUOTES, 'UTF-8');
        $eUrl    = htmlspecialchars(defined('URL') ? URL : 'https://primevisionsolutions.fr', ENT_QUOTES, 'UTF-8');
        $eAddr   = htmlspecialchars(defined('ADDR_STR') ? (ADDR_STR.', '.ADDR_ZIP.' '.ADDR_CITY) : '25 rue de Ponthieu, 75008 Paris', ENT_QUOTES, 'UTF-8');
        $ePre    = htmlspecialchars($preheader, ENT_QUOTES, 'UTF-8');
        $eBadge  = htmlspecialchars($badge, ENT_QUOTES, 'UTF-8');
        $eHead   = htmlspecialchars($headline, ENT_QUOTES, 'UTF-8');
        $eSub    = htmlspecialchars($subline, ENT_QUOTES, 'UTF-8');
        $year    = date('Y');

        return <<<HTML
  <!DOCTYPE html>
  <html lang="fr">
  <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="x-apple-disable-message-reformatting">
    <title>{$eHead}</title>
  </head>
  <body style="margin:0;padding:0;background-color:#EEF3FB;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,'Helvetica Neue',Arial,sans-serif;color:#0A1633;-webkit-font-smoothing:antialiased;">
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;mso-hide:all;">{$ePre}</div>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#EEF3FB;padding:32px 14px;">
      <tr>
        <td align="center">
          <table role="presentation" width="620" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:620px;background-color:#FFFFFF;border-radius:20px;overflow:hidden;border:1px solid #D9E3F4;box-shadow:0 18px 45px rgba(6,18,48,0.08);">
            <!-- Barre lumineuse supérieure -->
            <tr>
              <td style="height:5px;background:linear-gradient(90deg,#0B5CFF 0%,#00B8FF 55%,#2B3FD6 100%);font-size:0;line-height:0;">&nbsp;</td>
            </tr>
            <!-- En-tête Midnight Navy -->
            <tr>
              <td style="background-color:#06122B;background-image:radial-gradient(circle at 88% 12%,rgba(11,92,255,0.38),transparent 55%);padding:34px 38px 30px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                  <tr>
                    <td>
                      <a href="{$eUrl}" style="text-decoration:none;color:#FFFFFF;font-size:18px;font-weight:800;letter-spacing:-0.02em;">
                        <span style="display:inline-block;width:10px;height:10px;border-radius:50%;background-color:#00B8FF;margin-right:8px;vertical-align:middle;"></span>{$eSite}
                      </a>
                    </td>
                    <td align="right">
                      <span style="display:inline-block;padding:5px 12px;border-radius:999px;background-color:rgba(91,155,255,0.16);border:1px solid rgba(91,155,255,0.38);color:#8EC0FF;font-size:11px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;">{$eBadge}</span>
                    </td>
                  </tr>
                </table>
                <h1 style="margin:22px 0 8px;color:#FFFFFF;font-size:24px;line-height:1.25;font-weight:800;letter-spacing:-0.02em;">{$eHead}</h1>
                <p style="margin:0;color:#B8C6E3;font-size:14px;line-height:1.55;">{$eSub}</p>
              </td>
            </tr>
            <!-- Corps principal -->
            <tr>
              <td style="padding:34px 38px 30px;color:#172542;font-size:15px;line-height:1.68;">
                {$innerHtml}
              </td>
            </tr>
            <!-- Pied de page institutionnel -->
            <tr>
              <td style="background-color:#F6F9FE;border-top:1px solid #E3EBF8;padding:24px 38px;color:#5B6987;font-size:12px;line-height:1.6;">
                <p style="margin:0 0 8px;">{$footerNote}</p>
                <p style="margin:0;color:#7B88A4;">
                  <strong style="color:#0A1633;">{$eSite}</strong> · {$eAddr} · <a href="{$eUrl}/carrieres" style="color:#0B5CFF;text-decoration:none;font-weight:600;">primevisionsolutions.fr/carrieres</a><br>
                  © {$year} {$eSite}. Tous droits réservés.
                </p>
              </td>
            </tr>
          </table>
        </td>
      </tr>
    </table>
  </body>
  </html>
  HTML;
    }

    /**
     * 1) E-mail interne RH envoyé à contact@primevisionsolutions.com avec les données complètes + CV en pièce jointe.
     * @param array<string,mixed> $app
     * @param array<string,mixed> $offer
     */
    public static function sendAdminEmail(array $app, array $offer): bool
    {
        $fullName  = trim(($app['civility'] ? $app['civility'].' ' : '').$app['first_name'].' '.$app['last_name']);
        $jobTitle  = (string) ($app['offer_title'] ?: ($offer['title'] ?? 'Poste'));
        $jobRef    = (string) ($app['offer_ref'] ?: ($offer['reference'] ?? ''));
        $location  = (string) ($offer['location'] ?? 'Paris (75008)');
        $contract  = (string) ($offer['contract_type'] ?? 'CDI');
        $hours     = (string) ($offer['work_hours'] ?? '35h / semaine');
        $remote    = (string) ($offer['remote_policy'] ?? 'Télétravail possible');
        $salary    = (string) ($offer['salary'] ?? 'Selon l’expérience');
        $cvSizeStr = \App\Careers\CareerStore::formatBytes((int) ($app['cv_size'] ?? 0));
        $baseUrl   = defined('URL') ? rtrim(URL, '/') : 'https://primevisionsolutions.fr';
        $adminUrl  = $baseUrl.'/admin/careers.php?tab=applications&view='.(int) ($app['id'] ?? 0);
        $submitted = date('d/m/Y à H:i', strtotime((string) ($app['created_at'] ?? 'now')) ?: time());

        $subject = sprintf('[Candidature %s] %s — %s %s', $app['reference'], $jobTitle, $app['first_name'], strtoupper((string) $app['last_name']));

        $plain = "NOUVELLE CANDIDATURE REÇUE — PRIME VISION SOLUTIONS\n"
          ."====================================================\n\n"
          ."Référence dossier : {$app['reference']}\n"
          ."Date de réception : {$submitted}\n\n"
          ."POSTE DÉTECTÉ\n"
          ."- Intitulé       : {$jobTitle}\n"
          .($jobRef !== '' ? "- Référence offre: {$jobRef}\n" : '')
          ."- Contrat / Lieu : {$contract} · {$location} ({$hours}, {$remote})\n"
          ."- Rémunération   : {$salary}\n\n"
          ."INFORMATIONS DU CANDIDAT\n"
          .'- Civilité       : '.($app['civility'] !== '' ? $app['civility'] : 'Non précisée')."\n"
          ."- Nom            : {$app['last_name']}\n"
          ."- Prénom         : {$app['first_name']}\n"
          ."- E-mail         : {$app['email']}\n"
          ."- Téléphone      : {$app['phone']}\n"
          ."- CV joint       : {$app['cv_original_name']} ({$cvSizeStr})\n"
          .($app['message'] !== '' ? "\nMESSAGE / LIEN PROFIL DU CANDIDAT :\n{$app['message']}\n" : '')
          ."\nConsulter dans l'administration : {$adminUrl}\n";

        $e = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
        $msgBlock = '';
        if (trim((string) ($app['message'] ?? '')) !== '') {
            $msgHtml  = nl2br($e((string) $app['message']));
            $msgBlock = <<<HTML
        <div style="margin-top:20px;padding:18px 20px;border-radius:14px;background-color:#F7FAFF;border:1px solid #DCE7FA;">
          <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:#0B5CFF;margin-bottom:6px;">Message / Profil communiqué par le candidat</div>
          <div style="font-size:14px;color:#172542;line-height:1.6;">{$msgHtml}</div>
        </div>
  HTML;
        }

        $eRef      = $e((string) $app['reference']);
        $eJob      = $e($jobTitle);
        $eJobRef   = $e($jobRef !== '' ? $jobRef : '—');
        $eMetaJob  = $e($contract.' · '.$location.' · '.$hours.' · '.$remote);
        $eCiv      = $e($app['civility'] !== '' ? (string) $app['civility'] : 'M./Mme');
        $eLast     = $e((string) $app['last_name']);
        $eFirst    = $e((string) $app['first_name']);
        $eEmail    = $e((string) $app['email']);
        $ePhone    = $e((string) $app['phone']);
        $ePhoneHref = $e(preg_replace('/[^+\d]/', '', (string) $app['phone']) ?: (string) $app['phone']);
        $eCvName   = $e((string) $app['cv_original_name']);
        $eCvSize   = $e($cvSizeStr);
        $eAdminUrl = $e($adminUrl);
        $eMailSubj = rawurlencode('Votre candidature chez Prime Vision Solutions — '.$jobTitle);

        $innerHtml = <<<HTML
      <p style="margin:0 0 18px;font-size:15px;color:#172542;">
        Une nouvelle candidature vient d’être enregistrée depuis l’espace <strong>Carrières</strong> du site et son CV est joint directement à cet e-mail.
      </p>
  
      <!-- Bandeau Poste visé -->
      <div style="margin:0 0 22px;padding:18px 20px;border-radius:14px;background:linear-gradient(135deg,#F0F6FF 0%,#F9FBFF 100%);border:1px solid #C8DCFF;border-left:4px solid #0B5CFF;">
        <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:#0B5CFF;margin-bottom:4px;">Poste détecté automatiquement · Réf. {$eJobRef}</div>
        <div style="font-size:18px;font-weight:800;color:#06122B;margin-bottom:4px;">{$eJob}</div>
        <div style="font-size:13px;color:#4B5B7C;">{$eMetaJob}</div>
      </div>
  
      <!-- Fiche Candidat structurée -->
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:separate;border-spacing:0;border:1px solid #E2EAF6;border-radius:14px;overflow:hidden;font-size:14px;">
        <tr style="background-color:#F8FAFE;">
          <td style="padding:12px 16px;width:36%;font-weight:700;color:#4B5B7C;border-bottom:1px solid #E8EEF8;">Dossier</td>
          <td style="padding:12px 16px;color:#06122B;font-weight:700;border-bottom:1px solid #E8EEF8;">{$eRef} <span style="font-weight:400;color:#667594;">({$e($submitted)})</span></td>
        </tr>
        <tr>
          <td style="padding:12px 16px;font-weight:700;color:#4B5B7C;border-bottom:1px solid #E8EEF8;">Civilité</td>
          <td style="padding:12px 16px;color:#06122B;border-bottom:1px solid #E8EEF8;">{$eCiv}</td>
        </tr>
        <tr style="background-color:#F8FAFE;">
          <td style="padding:12px 16px;font-weight:700;color:#4B5B7C;border-bottom:1px solid #E8EEF8;">Nom</td>
          <td style="padding:12px 16px;color:#06122B;font-weight:700;border-bottom:1px solid #E8EEF8;">{$eLast}</td>
        </tr>
        <tr>
          <td style="padding:12px 16px;font-weight:700;color:#4B5B7C;border-bottom:1px solid #E8EEF8;">Prénom</td>
          <td style="padding:12px 16px;color:#06122B;font-weight:700;border-bottom:1px solid #E8EEF8;">{$eFirst}</td>
        </tr>
        <tr style="background-color:#F8FAFE;">
          <td style="padding:12px 16px;font-weight:700;color:#4B5B7C;border-bottom:1px solid #E8EEF8;">Adresse e-mail</td>
          <td style="padding:12px 16px;border-bottom:1px solid #E8EEF8;"><a href="mailto:{$eEmail}" style="color:#0B5CFF;font-weight:600;text-decoration:none;">{$eEmail}</a></td>
        </tr>
        <tr>
          <td style="padding:12px 16px;font-weight:700;color:#4B5B7C;border-bottom:1px solid #E8EEF8;">Téléphone</td>
          <td style="padding:12px 16px;border-bottom:1px solid #E8EEF8;"><a href="tel:{$ePhoneHref}" style="color:#06122B;font-weight:600;text-decoration:none;">{$ePhone}</a></td>
        </tr>
        <tr style="background-color:#F8FAFE;">
          <td style="padding:12px 16px;font-weight:700;color:#4B5B7C;">Curriculum Vitae</td>
          <td style="padding:12px 16px;color:#067647;font-weight:700;">📎 {$eCvName} <span style="font-weight:400;color:#5B6987;">({$eCvSize} — joint à cet e-mail &amp; archivé dans l’admin)</span></td>
        </tr>
      </table>
  
      {$msgBlock}
  
      <!-- Boutons d'action -->
      <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin-top:26px;">
        <tr>
          <td style="padding-right:12px;">
            <a href="{$eAdminUrl}" style="display:inline-block;padding:13px 24px;border-radius:999px;background-color:#0B5CFF;color:#FFFFFF;font-size:14px;font-weight:700;text-decoration:none;">Ouvrir dans le tableau de bord →</a>
          </td>
          <td>
            <a href="mailto:{$eEmail}?subject={$eMailSubj}" style="display:inline-block;padding:12px 22px;border-radius:999px;background-color:#EEF4FF;border:1px solid #C5D8FF;color:#0B5CFF;font-size:14px;font-weight:700;text-decoration:none;">Répondre au candidat</a>
          </td>
        </tr>
      </table>
  HTML;

        $html = self::emailShellHtml(
            "Nouvelle candidature de {$fullName} pour le poste {$jobTitle}",
            'Recrutement RH',
            'Nouvelle candidature reçue',
            "{$fullName} vient de postuler à l’offre « {$jobTitle} ».",
            $innerHtml,
            'Notification interne automatique envoyée par le module Carrières de Prime Vision Solutions. Cliquez sur « Répondre » dans votre messagerie pour écrire directement au candidat.'
        );

        $cvPath     = \App\Careers\CareerStore::cvPath((string) ($app['cv_stored_name'] ?? ''));
        $attachment = $cvPath ? [
            'name' => (string) $app['cv_original_name'],
            'mime' => (string) $app['cv_mime'],
            'path' => $cvPath,
        ] : null;

        return self::sendMimeMail(
            CAREERS_RECRUITMENT_EMAIL,
            CAREERS_NOREPLY_EMAIL,
            'Prime Vision Solutions — Recrutement',
            $app['first_name'].' '.$app['last_name'].' <'.$app['email'].'>',
            $subject,
            $plain,
            $html,
            $attachment
        );
    }

    /**
     * 2) Accusé de réception envoyé au candidat depuis no-reply@primevisionsolutions.fr.
     * Contient le paragraphe personnalisé :
     * « Bonjour M./Mme [Nom et Prénom], nous avons bien reçu votre candidature sur le poste [Nom du poste]... »
     * @param array<string,mixed> $app
     * @param array<string,mixed> $offer
     */
    public static function sendCandidateEmail(array $app, array $offer): bool
    {
        $candEmail = trim((string) ($app['email'] ?? ''));
        if (!filter_var($candEmail, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $lang      = (string) ($app['lang_code'] ?? 'fr');
        $civ       = (string) ($app['civility'] ?? '');
        $honorific = $civ !== '' ? $civ : 'M./Mme';
        $fullName  = trim($app['last_name'].' '.$app['first_name']);
        $jobTitle  = (string) ($app['offer_title'] ?: ($offer['title'] ?? ''));
        $location  = (string) ($offer['location'] ?? 'Paris (75008)');
        $contract  = (string) ($offer['contract_type'] ?? 'CDI');
        $hours     = (string) ($offer['work_hours'] ?? '35h / semaine');
        $baseUrl   = defined('URL') ? rtrim(URL, '/') : 'https://primevisionsolutions.fr';
        $offerUrl  = $baseUrl.'/carrieres/'.rawurlencode((string) ($app['offer_slug'] ?? ''));
        $submitted = date('d/m/Y à H:i', strtotime((string) ($app['created_at'] ?? 'now')) ?: time());
        $e         = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');

        if ($lang === 'en') {
            $enHon   = $civ === 'M.' ? 'Mr.' : ($civ === 'Mme' ? 'Ms.' : 'Mr./Ms.');
            $subject = "Application received — {$jobTitle} | Prime Vision Solutions";
            $badge   = 'Application Confirmed';
            $head    = 'Thank you for your application';
            $sub     = "Reference {$app['reference']} · {$jobTitle}";
            $p1Plain = "Hello {$enHon} {$fullName},\n\nWe have received your application for the position of \"{$jobTitle}\" at Prime Vision Solutions, and we sincerely thank you for your interest in joining our team in Paris.";
            $p2Plain = "Our recruitment and technical leads will carefully review your resume ({$app['cv_original_name']}). If your profile matches the requirements of this role, we will reach out within 5 to 10 business days to schedule an introductory call.";
            $foot    = 'This is an automated message sent from no-reply@primevisionsolutions.fr — please do not reply directly to this email. You can review our GDPR privacy policy at primevisionsolutions.fr/confidentialite.';
            $lblRef  = 'Application ID';
            $lblRole = 'Position';
            $lblLoc  = 'Location & Schedule';
            $lblCv   = 'Resume received';
            $lblNext = 'What happens next?';
            $steps   = [
                '<strong>1. Careful review</strong> — Our team reviews every application with human attention (5–10 business days).',
                '<strong>2. Intro call (20 min)</strong> — A relaxed phone/video chat to discuss your background, goals and work preferences.',
                '<strong>3. Team &amp; craft interview</strong> — Meet your future peers to explore concrete projects and culture.',
            ];
            $ctaLbl  = 'View job posting →';
            $signOff = "Warm regards,\nThe Recruitment Team — Prime Vision Solutions";
            $p1Html  = "Hello <strong>{$e($enHon)} {$e($fullName)}</strong>,<br><br>We have received your application for the position of <strong>« {$e($jobTitle)} »</strong> at <strong>Prime Vision Solutions</strong>, and we sincerely thank you for your interest in joining our team.";
            $p2Html  = "Our recruitment team is now reviewing your resume (<strong>{$e((string) $app['cv_original_name'])}</strong>) with great care. Should your background match our current needs, we will get back to you within <strong>5 to 10 business days</strong> to arrange an initial conversation.";
            $signHtml = 'Warm regards,<br><strong style="color:#06122B;">The Recruitment Team — Prime Vision Solutions</strong>';
        } elseif ($lang === 'it') {
            $itHon   = $civ === 'M.' ? 'Sig.' : ($civ === 'Mme' ? 'Sig.ra' : 'Sig./Sig.ra');
            $subject = "Candidatura ricevuta — {$jobTitle} | Prime Vision Solutions";
            $badge   = 'Candidatura Ricevuta';
            $head    = 'Abbiamo ricevuto la tua candidatura';
            $sub     = "Riferimento {$app['reference']} · {$jobTitle}";
            $p1Plain = "Buongiorno {$itHon} {$fullName},\n\nabbiamo ricevuto la tua candidatura per la posizione di « {$jobTitle} » presso Prime Vision Solutions e ti ringraziamo sinceramente per l'interesse dimostrato verso la nostra agenzia.";
            $p2Plain = "Il nostro team esaminerà con attenzione il tuo profilo e il tuo CV ({$app['cv_original_name']}). Se la tua esperienza risulterà in linea con la posizione, ti ricontatteremo entro 5–10 giorni lavorativi per un primo colloquio conoscitivo.";
            $foot    = 'Questo messaggio automatico è inviato da no-reply@primevisionsolutions.fr — ti preghiamo di non rispondere direttamente a questa email. Informativa sulla privacy GDPR disponibile su primevisionsolutions.fr/confidentialite.';
            $lblRef  = 'Numero pratica';
            $lblRole = 'Posizione';
            $lblLoc  = 'Sede & Orario';
            $lblCv   = 'CV ricevuto';
            $lblNext = 'Le prossime tappe';
            $steps   = [
                '<strong>1. Analisi del profilo</strong> — Esaminiamo ogni candidatura con cura entro 5–10 giorni lavorativi.',
                '<strong>2. Primo colloquio (20 min)</strong> — Un confronto telefonico o video sul tuo percorso e sulle tue aspettative.',
                '<strong>3. Colloquio tecnico / team</strong> — Incontro con il responsabile del polo per approfondire progetti e metodo di lavoro.',
            ];
            $ctaLbl  = 'Rivedi l’offerta di lavoro →';
            $signOff = "Cordiali saluti,\nIl Team Risorse Umane — Prime Vision Solutions";
            $p1Html  = "Buongiorno <strong>{$e($itHon)} {$e($fullName)}</strong>,<br><br>abbiamo ricevuto la tua candidatura per la posizione di <strong>« {$e($jobTitle)} »</strong> presso <strong>Prime Vision Solutions</strong> e ti ringraziamo sinceramente per l’interesse dimostrato verso il nostro team.";
            $p2Html  = "Il nostro team di selezione esaminerà con attenzione il tuo CV (<strong>{$e((string) $app['cv_original_name'])}</strong>). Se il tuo profilo risulterà in linea con le esigenze del ruolo, ti contatteremo entro <strong>5–10 giorni lavorativi</strong> per fissare un primo colloquio conoscitivo.";
            $signHtml = 'Cordiali saluti,<br><strong style="color:#06122B;">Il Team Risorse Umane — Prime Vision Solutions</strong>';
        } else {
            $subject = "Confirmation de votre candidature — {$jobTitle} | Prime Vision Solutions";
            $badge   = 'Candidature enregistrée';
            $head    = 'Votre candidature a bien été reçue';
            $sub     = "Dossier {$app['reference']} · Reçue le {$submitted}";
            $p1Plain = "Bonjour {$honorific} {$fullName},\n\nNous avons bien reçu votre candidature sur le poste « {$jobTitle} » au sein de Prime Vision Solutions, et nous vous remercions sincèrement pour l’intérêt que vous portez à notre agence et à nos équipes.";
            $p2Plain = "Votre dossier ainsi que votre CV ({$app['cv_original_name']}) ont été transmis à notre équipe recrutement qui va les étudier avec la plus grande attention. Si votre profil correspond aux attentes de ce poste, nous reviendrons vers vous sous 5 à 10 jours ouvrés afin de convenir d’un premier échange.";
            $foot    = 'Cet e-mail automatique vous est adressé depuis no-reply@primevisionsolutions.fr — merci de ne pas répondre directement à ce message. Consultez notre politique de confidentialité (RGPD) sur primevisionsolutions.fr/confidentialite.';
            $lblRef  = 'Référence de suivi';
            $lblRole = 'Poste visé';
            $lblLoc  = 'Lieu & Rythme';
            $lblCv   = 'CV enregistré';
            $lblNext = 'Les prochaines étapes';
            $steps   = [
                '<strong>1. Étude attentive de votre profil</strong> — Chaque candidature est lue par notre équipe recrutement et le référent métier (retour sous 5 à 10 jours ouvrés).',
                '<strong>2. Premier échange découverte (20 min)</strong> — Un point téléphonique ou visio pour échanger sur votre parcours, vos envies et le cadre du poste.',
                '<strong>3. Rencontre métier &amp; équipe</strong> — Un entretien bienveillant autour de cas concrets avec votre futur pôle à Paris ou en visio.',
            ];
            $ctaLbl  = 'Revoir le descriptif du poste →';
            $signOff = "À très bientôt,\nL’équipe Recrutement — Prime Vision Solutions";
            $p1Html  = "Bonjour <strong>{$e($honorific)} {$e($fullName)}</strong>,<br><br>Nous avons bien reçu votre candidature sur le poste <strong>« {$e($jobTitle)} »</strong> au sein de <strong>Prime Vision Solutions</strong>, et nous vous remercions sincèrement pour l’intérêt que vous portez à notre agence et à nos équipes.";
            $p2Html  = "Votre dossier ainsi que votre CV (<strong>{$e((string) $app['cv_original_name'])}</strong>) ont bien été transmis à notre équipe recrutement qui va les étudier avec la plus grande attention. Si votre profil correspond aux attentes de ce poste, nous reviendrons vers vous sous <strong>5 à 10 jours ouvrés</strong> afin de planifier un premier échange.";
            $signHtml = 'À très bientôt,<br><strong style="color:#06122B;">L’équipe Recrutement — Prime Vision Solutions</strong>';
        }

        $plain = $p1Plain."\n\n".$p2Plain."\n\n"
          ."----------------------------------------------------\n"
          ."{$lblRef} : {$app['reference']}\n"
          ."{$lblRole} : {$jobTitle}\n"
          ."{$lblLoc} : {$contract} · {$location} · {$hours}\n"
          ."{$lblCv} : {$app['cv_original_name']}\n"
          ."----------------------------------------------------\n\n"
          .$signOff."\n".$offerUrl."\n";

        $stepsHtml = '';
        foreach ($steps as $stLine) {
            $stepsHtml .= '<li style="margin:0 0 8px;color:#273656;font-size:14px;line-height:1.55;">'.$stLine.'</li>';
        }

        $eRef      = $e((string) $app['reference']);
        $eJob      = $e($jobTitle);
        $eLoc      = $e($contract.' · '.$location.' · '.$hours);
        $eCv       = $e((string) $app['cv_original_name']);
        $eOfferUrl = $e($offerUrl);

        $innerHtml = <<<HTML
      <p style="margin:0 0 16px;font-size:15.5px;color:#10203F;line-height:1.7;">{$p1Html}</p>
      <p style="margin:0 0 24px;font-size:15px;color:#2C3D5E;line-height:1.7;">{$p2Html}</p>
  
      <!-- Carte récapitulative élégante -->
      <div style="margin:0 0 24px;padding:20px 22px;border-radius:16px;background:linear-gradient(180deg,#F5F9FF 0%,#FCFDFE 100%);border:1px solid #D5E3FA;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size:14px;">
          <tr>
            <td style="padding:6px 0;color:#5B6987;width:38%;">{$e($lblRef)}</td>
            <td style="padding:6px 0;color:#06122B;font-weight:700;">{$eRef}</td>
          </tr>
          <tr>
            <td style="padding:6px 0;color:#5B6987;">{$e($lblRole)}</td>
            <td style="padding:6px 0;color:#0B5CFF;font-weight:700;">{$eJob}</td>
          </tr>
          <tr>
            <td style="padding:6px 0;color:#5B6987;">{$e($lblLoc)}</td>
            <td style="padding:6px 0;color:#06122B;">{$eLoc}</td>
          </tr>
          <tr>
            <td style="padding:6px 0;color:#5B6987;">{$e($lblCv)}</td>
            <td style="padding:6px 0;color:#067647;font-weight:600;">✓ {$eCv}</td>
          </tr>
        </table>
      </div>
  
      <!-- Prochaines étapes -->
      <div style="margin:0 0 26px;padding:18px 22px;border-radius:14px;background-color:#F8FAFC;border:1px solid #E5ECF6;">
        <div style="font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:0.08em;color:#0B5CFF;margin-bottom:10px;">{$e($lblNext)}</div>
        <ul style="margin:0;padding-left:18px;">{$stepsHtml}</ul>
      </div>
  
      <div style="margin:0 0 26px;">
        <a href="{$eOfferUrl}" style="display:inline-block;padding:13px 26px;border-radius:999px;background-color:#0B5CFF;color:#FFFFFF;font-size:14px;font-weight:700;text-decoration:none;">{$e($ctaLbl)}</a>
      </div>
  
      <p style="margin:0;font-size:14.5px;color:#2C3D5E;line-height:1.65;">{$signHtml}</p>
  HTML;

        $html = self::emailShellHtml(
            "Bonjour {$honorific} {$fullName}, nous avons bien reçu votre candidature sur le poste {$jobTitle}.",
            $badge,
            $head,
            $sub,
            $innerHtml,
            $foot
        );

        // Aucun en-tête Reply-To : le candidat voit uniquement l'adresse d'expédition no-reply@primevisionsolutions.fr
        return self::sendMimeMail(
            $candEmail,
            CAREERS_NOREPLY_EMAIL,
            'Prime Vision Solutions',
            '',
            $subject,
            $plain,
            $html,
            null
        );
    }
}
