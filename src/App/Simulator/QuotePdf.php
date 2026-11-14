<?php

declare(strict_types=1);

namespace App\Simulator;

require_once \dirname(__DIR__, 2).'/Cms/pdf-quote.php'; // constantes et façades historiques

/**
 * Bibliothèque migrée depuis src/Cms/pdf-quote.php (les fonctions historiques restent disponibles comme façades).
 */
final class QuotePdf
{
    /**
     * Générateur natif PDF 1.4 — Devis estimatif Prime Vision Solutions.
     * 100 % autonome en PHP 8+ (aucune bibliothèque tierce ni extension GD/Imagick requise).
     * Intègre le logo PNG officiel avec canal alpha (/SMask), la typographie vectorielle
     * encodée WinAnsi (accents français & symbole €) et la charte graphique Prime Vision.
     */
    public static function winansi(string $s): string
    {
        // Normalisation des espaces insécables et caractères spéciaux
        $s = str_replace(["\u{202F}", "\u{00A0}", "\r", "\n", "\t"], ' ', $s);
        static $cp1252Map = [
            '€' => "\x80", '‚' => "\x82", 'ƒ' => "\x83", '„' => "\x84", '…' => "\x85",
            '†' => "\x86", '‡' => "\x87", 'ˆ' => "\x88", '‰' => "\x89", 'Š' => "\x8A",
            '‹' => "\x8B", 'Œ' => "\x8C", 'Ž' => "\x8E", '‘' => "\x91", '’' => "\x92",
            '“' => "\x93", '”' => "\x94", '•' => "\x95", '–' => "\x96", '—' => "\x97",
            '˜' => "\x98", '™' => "\x99", 'š' => "\x9A", '›' => "\x9B", 'œ' => "\x9C",
            'ž' => "\x9E", 'Ÿ' => "\x9F", '✓' => '-',    '✦' => '*',    '→' => '->',
        ];

        $out = '';
        $chars = preg_split('//u', $s, -1, PREG_SPLIT_NO_EMPTY);
        if (!is_array($chars)) {
            return '';
        }

        foreach ($chars as $ch) {
            if (isset($cp1252Map[$ch])) {
                $out .= $cp1252Map[$ch];
                continue;
            }
            $len = strlen($ch);
            if ($len === 1) {
                $ord = ord($ch);
                if ($ord >= 32 && $ord <= 126) {
                    $out .= $ch;
                }
                continue;
            }
            if ($len === 2) {
                $b1 = ord($ch[0]);
                $b2 = ord($ch[1]);
                $cp = (($b1 & 0x1F) << 6) | ($b2 & 0x3F);
                if ($cp >= 0xA0 && $cp <= 0xFF) {
                    $out .= chr($cp);
                    continue;
                }
            }
            $out .= '?';
        }

        return strtr($out, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)']);
    }

    public static function truncate(string $s, int $max): string
    {
        $s = trim((string) preg_replace('/\s+/u', ' ', $s));
        return mb_strlen($s, 'UTF-8') > $max ? rtrim(mb_substr($s, 0, $max - 1, 'UTF-8')).'…' : $s;
    }

    /**
     * Extrait les flux RGB et Alpha (FlateDecode) d'un PNG RGBA 8-bit non entrelacé
     * avec sous-échantillonnage x2 pour un PDF léger (~35 Ko) et ultra-net (240+ DPI).
     *
     * @return array{w:int,h:int,rgb:string,alpha:string}|null
     */
    public static function loadLogo(string $pngPath): ?array
    {
        if (!is_file($pngPath) || !function_exists('zlib_decode') || !function_exists('gzcompress')) {
            return null;
        }

        $cacheFile = defined('STORAGE_PATH')
          ? STORAGE_PATH.'/cache/pdf-logo-'.md5($pngPath.':'.(string) @filemtime($pngPath)).'.bin'
          : '';
        if ($cacheFile !== '' && is_file($cacheFile)) {
            $cached = @unserialize((string) @file_get_contents($cacheFile), ['allowed_classes' => false]);
            if (is_array($cached) && isset($cached['w'], $cached['h'], $cached['rgb'], $cached['alpha'])) {
                return $cached;
            }
        }

        $bin = @file_get_contents($pngPath);
        if ($bin === false || strlen($bin) < 33 || substr($bin, 0, 8) !== "\x89PNG\r\n\x1a\n") {
            return null;
        }

        $pos = 8;
        $len = strlen($bin);
        $w = 0;
        $h = 0;
        $bit = 0;
        $ct = 0;
        $interlace = 0;
        $idat = '';

        while ($pos + 8 <= $len) {
            $cLen  = unpack('N', substr($bin, $pos, 4))[1];
            $cType = substr($bin, $pos + 4, 4);
            $pos  += 8;
            if ($pos + $cLen + 4 > $len) {
                break;
            }
            $chunk = substr($bin, $pos, $cLen);
            $pos  += $cLen + 4;

            if ($cType === 'IHDR' && $cLen >= 13) {
                $ihdr = unpack('Nw/Nh/Cbit/Cct/Ccomp/Cfilter/Cinterlace', $chunk);
                $w = (int) $ihdr['w'];
                $h = (int) $ihdr['h'];
                $bit = (int) $ihdr['bit'];
                $ct = (int) $ihdr['ct'];
                $interlace = (int) $ihdr['interlace'];
            } elseif ($cType === 'IDAT') {
                $idat .= $chunk;
            } elseif ($cType === 'IEND') {
                break;
            }
        }

        // Supporte RGBA 8-bit (ct=6) ou RGB 8-bit (ct=2) non entrelacé
        if ($w <= 0 || $h <= 0 || $bit !== 8 || !in_array($ct, [2, 6], true) || $interlace !== 0 || $idat === '') {
            return null;
        }

        $raw = @zlib_decode($idat);
        $bpp = ($ct === 6) ? 4 : 3;
        $stride = $w * $bpp;
        if ($raw === false || strlen($raw) < ($stride + 1) * $h) {
            return null;
        }

        $step = ($w > 500) ? 2 : 1;
        $outW = intdiv($w, $step);
        $outH = intdiv($h, $step);
        $rgb = '';
        $alpha = '';
        $prevRow = str_repeat("\x00", $stride);
        $offset = 0;

        for ($y = 0; $y < $h; $y++) {
            $filter = ord($raw[$offset]);
            $row = substr($raw, $offset + 1, $stride);
            $offset += $stride + 1;

            if ($filter === 1) { // Sub
                for ($i = $bpp; $i < $stride; $i++) {
                    $row[$i] = chr((ord($row[$i]) + ord($row[$i - $bpp])) & 0xFF);
                }
            } elseif ($filter === 2) { // Up
                for ($i = 0; $i < $stride; $i++) {
                    $row[$i] = chr((ord($row[$i]) + ord($prevRow[$i])) & 0xFF);
                }
            } elseif ($filter === 3) { // Average
                for ($i = 0; $i < $stride; $i++) {
                    $left = ($i >= $bpp) ? ord($row[$i - $bpp]) : 0;
                    $up   = ord($prevRow[$i]);
                    $row[$i] = chr((ord($row[$i]) + (($left + $up) >> 1)) & 0xFF);
                }
            } elseif ($filter === 4) { // Paeth
                for ($i = 0; $i < $stride; $i++) {
                    $a = ($i >= $bpp) ? ord($row[$i - $bpp]) : 0;
                    $b = ord($prevRow[$i]);
                    $c = ($i >= $bpp) ? ord($prevRow[$i - $bpp]) : 0;
                    $p = $a + $b - $c;
                    $pa = abs($p - $a);
                    $pb = abs($p - $b);
                    $pc = abs($p - $c);
                    $pr = ($pa <= $pb && $pa <= $pc) ? $a : (($pb <= $pc) ? $b : $c);
                    $row[$i] = chr((ord($row[$i]) + $pr) & 0xFF);
                }
            }

            $prevRow = $row;

            if ($y % $step === 0 && intdiv($y, $step) < $outH) {
                for ($x = 0; $x < $outW; $x++) {
                    $px = ($x * $step) * $bpp;
                    $rgb .= substr($row, $px, 3);
                    $alpha .= ($ct === 6) ? $row[$px + 3] : "\xFF";
                }
            }
        }

        $res = [
            'w'     => $outW,
            'h'     => $outH,
            'rgb'   => (string) gzcompress($rgb, 6),
            'alpha' => (string) gzcompress($alpha, 6),
        ];

        if ($cacheFile !== '' && is_dir(dirname($cacheFile)) && is_writable(dirname($cacheFile))) {
            @file_put_contents($cacheFile, serialize($res));
        }

        return $res;
    }

    /**
     * Construit le binaire PDF 1.4 complet du devis estimatif.
     *
     * @param array<string, mixed> $calc   Résultat de pvs_sim_compute()
     * @param array<string, string> $client Coordonnées optionnelles du visiteur (name, company, email, phone, note)
     * @param array<string, string> $company Coordonnées Prime Vision Solutions (name, street, city, email, phone, logo_path)
     */
    public static function build(array $calc, array $client, array $company, string $ref): string
    {
        $lg = (string) ($calc['lang'] ?? (function_exists('pvs_current_lang') ? \App\I18n\Languages::current() : 'fr'));
        if (!in_array($lg, ['en', 'it'], true)) {
            $lg = 'fr';
        }
        $L = static fn(string $fr, string $en, string $it): string => match ($lg) {
            'en'    => $en,
            'it'    => $it,
            default => $fr,
        };
        $fmtNum = static fn(int $n): string => number_format($n, 0, ',', ' ').' €';
        $f = static fn(float $n): string => rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.') ?: '0';

        $rgbFill = static fn(float $r, float $g, float $b): string => sprintf("%.3f %.3f %.3f rg\n", $r / 255, $g / 255, $b / 255);
        $rgbStrk = static fn(float $r, float $g, float $b): string => sprintf("%.3f %.3f %.3f RG\n", $r / 255, $g / 255, $b / 255);

        $roundRect = static function (float $x, float $y, float $w, float $h, float $r, string $op = 'f') use ($f): string {
            $k = 0.55228475 * $r;
            $x2 = $x + $w;
            $y2 = $y + $h;
            return $f($x + $r).' '.$f($y)." m\n"
              .$f($x2 - $r).' '.$f($y)." l\n"
              .$f($x2 - $r + $k).' '.$f($y).' '.$f($x2).' '.$f($y + $r - $k).' '.$f($x2).' '.$f($y + $r)." c\n"
              .$f($x2).' '.$f($y2 - $r)." l\n"
              .$f($x2).' '.$f($y2 - $r + $k).' '.$f($x2 - $r + $k).' '.$f($y2).' '.$f($x2 - $r).' '.$f($y2)." c\n"
              .$f($x + $r).' '.$f($y2)." l\n"
              .$f($x + $r - $k).' '.$f($y2).' '.$f($x).' '.$f($y2 - $r + $k).' '.$f($x).' '.$f($y2 - $r)." c\n"
              .$f($x).' '.$f($y + $r)." l\n"
              .$f($x).' '.$f($y + $r - $k).' '.$f($x + $r - $k).' '.$f($y).' '.$f($x + $r).' '.$f($y)." c\n"
              .$op."\n";
        };

        $textAt = static function (string $font, float $size, float $x, float $y, string $str) use ($f): string {
            return "BT /{$font} ".$f($size).' Tf '.$f($x).' '.$f($y).' Td ('.self::winansi($str).") Tj ET\n";
        };

        // Largeur approximative Helvetica pour alignement à droite impeccable
        $approxWidth = static function (string $str, float $size, bool $bold = false): float {
            $len = mb_strlen($str, 'UTF-8');
            $narrow = preg_match_all('/[ilI1\.,:;!\'\s]/u', $str);
            $wide   = preg_match_all('/[MW@€%OQGCD]/u', $str);
            $units  = ($len - $narrow - $wide) * 0.53 + $narrow * 0.27 + $wide * 0.72;
            return $units * $size * ($bold ? 1.05 : 1.0);
        };

        $textRight = static function (string $font, float $size, float $rightX, float $y, string $str, bool $bold = false) use ($textAt, $approxWidth): string {
            $w = $approxWidth($str, $size, $bold);
            return $textAt($font, $size, $rightX - $w, $y, $str);
        };

        $logo = !empty($company['logo_path']) ? self::loadLogo((string) $company['logo_path']) : null;

        $W = 595.28;
        $H = 841.89;
        $cs = "q\n";

        // 1. FOND GÉNÉRAL BLANC PUR
        $cs .= $rgbFill(255, 255, 255)."0 0 {$f($W)} {$f($H)} re f\n";

        // 2. EN-TÊTE PREMIUM MIDNIGHT NAVY + ACCENTS SAPHIR
        $hdrBottom = 724.0;
        $hdrH = $H - $hdrBottom;
        $cs .= $rgbFill(6, 18, 43)."0 {$f($hdrBottom)} {$f($W)} {$f($hdrH)} re f\n";
        // Forme géométrique décorative bleu nuit profond à droite
        $cs .= $rgbFill(11, 38, 88)."355 {$f($hdrBottom)} {$f($W - 355)} {$f($hdrH)} re f\n";
        $cs .= $rgbFill(9, 29, 68)."310 {$f($hdrBottom)} 95 {$f($hdrH)} re f\n";
        // Liseré lumineux électrique en bas de l'en-tête
        $cs .= $rgbFill(11, 92, 255)."0 {$f($hdrBottom - 2.5)} 390 2.5 re f\n";
        $cs .= $rgbFill(0, 184, 255)."390 {$f($hdrBottom - 2.5)} {$f($W - 390)} 2.5 re f\n";

        // Logo officiel Prime Vision Solutions (ou emblème vectoriel si absent)
        if ($logo !== null) {
            $lw = 128.0;
            $lh = $lw * ($logo['h'] / max(1, $logo['w']));
            $lx = 38.0;
            $ly = $hdrBottom + ($hdrH - $lh) / 2.0;
            $cs .= "q {$f($lw)} 0 0 {$f($lh)} {$f($lx)} {$f($ly)} cm /ImLogo Do Q\n";
        } else {
            $cs .= $rgbFill(11, 92, 255).$roundRect(38, 766, 36, 36, 9, 'f');
            $cs .= $rgbFill(255, 255, 255).$textAt('F2', 14, 46, 779, 'PV');
            $cs .= $rgbFill(255, 255, 255).$textAt('F2', 14, 84, 786, 'PRIME VISION');
            $cs .= $rgbFill(142, 188, 255).$textAt('F1', 8.5, 84, 773, 'S O L U T I O N S');
        }

        // Bloc titre à droite dans l'en-tête
        $cs .= $rgbFill(11, 92, 255).$roundRect(414, 800, 145, 19, 9.5, 'f');
        $cs .= $rgbFill(255, 255, 255).$textAt('F2', 7.7, match ($lg) {
            'en' => 442, 'it' => 436, default => 425
        }, 806.8, $L('ESTIMATION BUDGÉTAIRE', 'BUDGET ESTIMATE', 'STIMA DI BUDGET'));
        $cs .= $rgbFill(255, 255, 255).$textRight('F2', 15.5, 559, 776, $L('Devis estimatif sur mesure', 'Custom Project Estimate', 'Preventivo estimativo su misura'), true);
        $issueDate = $lg === 'en' ? date('Y-m-d') : date('d/m/Y');
        $validDate = $lg === 'en' ? date('Y-m-d', strtotime('+30 days')) : date('d/m/Y', strtotime('+30 days'));
        $cs .= $rgbFill(184, 208, 244).$textRight('F1', 8.3, 559, 757, $L('Réf. : '.$ref.'   ·   Émis le '.$issueDate, 'Ref.: '.$ref.'   ·   Issued '.$issueDate, 'Rif.: '.$ref.'   ·   Emesso il '.$issueDate), false);
        $cs .= $rgbFill(132, 174, 236).$textRight('F1', 7.8, 559, 743, $L('Validité indicative : 30 jours (jusqu’au '.$validDate.')', 'Indicative validity: 30 days (until '.$validDate.')', 'Validità indicativa: 30 giorni (fino al '.$validDate.')'), false);

        // 3. CARTES D'IDENTITÉ : AGENCE ÉMETTRICE & CLIENT / PROJET
        $cardY = 614.0;
        $cardH = 92.0;

        // Carte gauche : Prime Vision Solutions
        $cs .= $rgbFill(243, 247, 255).$rgbStrk(205, 222, 250)."0.8 w\n".$roundRect(36, $cardY, 256, $cardH, 8, 'B');
        $cs .= $rgbFill(11, 92, 255)."36 {$f($cardY + 12)} 3.2 {$f($cardH - 24)} re f\n";
        $cs .= $rgbFill(11, 92, 255).$textAt('F2', 7.3, 49, $cardY + 75, $L('AGENCE ÉMETTRICE', 'ISSUING AGENCY', 'AGENZIA EMITTENTE'));
        $cs .= $rgbFill(7, 22, 51).$textAt('F2', 10.8, 49, $cardY + 60, (string) ($company['name'] ?? 'Prime Vision Solutions'));

        $addrLine = trim(((string) ($company['street'] ?? '')).', '.((string) ($company['city'] ?? '')));
        $mailLine = (string) ($company['email'] ?? 'contact@primevisionsolutions.fr');
        $phoneVal = trim((string) ($company['phone'] ?? ''));
        $phoneLine = $phoneVal !== '' ? $phoneVal : $L('Sur rendez-vous (réponse sous 24 h)', 'By appointment (reply within 24h)', 'Su appuntamento (risposta entro 24h)');

        $cs .= $rgbFill(52, 73, 108);
        $cs .= $textAt('F1', 8.1, 49, $cardY + 45, $L('Adresse : ', 'Address: ', 'Indirizzo: ').self::truncate($addrLine, 44));
        $cs .= $textAt('F1', 8.1, 49, $cardY + 33, $L('E-mail : ', 'Email: ', 'E-mail: ').$mailLine);
        $cs .= $textAt('F1', 8.1, 49, $cardY + 21, $L('Téléphone : ', 'Phone: ', 'Telefono: ').$phoneLine);
        $cs .= $rgbFill(100, 120, 154).$textAt('F1', 7.3, 49, $cardY + 9, 'Web : primevisionsolutions.fr  ·  SIRET : 130 493 273 00010');

        // Carte droite : Coordonnées du visiteur
        $cs .= $rgbFill(255, 255, 255).$rgbStrk(212, 226, 248)."0.8 w\n".$roundRect(303, $cardY, 256, $cardH, 8, 'B');
        $cs .= $rgbFill(11, 92, 255).$textAt('F2', 7.3, 316, $cardY + 75, $L('PRÉPARÉ POUR', 'PREPARED FOR', 'PREPARATO PER'));

        $cName    = trim((string) ($client['name'] ?? ''));
        $cCompany = trim((string) ($client['company'] ?? ''));
        $cEmail   = trim((string) ($client['email'] ?? ''));
        $cPhone   = trim((string) ($client['phone'] ?? ''));

        if ($cName !== '' || $cCompany !== '' || $cEmail !== '' || $cPhone !== '') {
            $headline = $cName !== '' ? $cName : $cCompany;
            $cs .= $rgbFill(7, 22, 51).$textAt('F2', 10.6, 316, $cardY + 60, self::truncate($headline, 36));
            $cy = $cardY + 45;
            $cs .= $rgbFill(52, 73, 108);
            if ($cCompany !== '' && $cCompany !== $headline) {
                $cs .= $textAt('F1', 8.1, 316, $cy, $L('Entreprise : ', 'Company: ', 'Azienda: ').self::truncate($cCompany, 34));
                $cy -= 12;
            }
            if ($cEmail !== '') {
                $cs .= $textAt('F1', 8.1, 316, $cy, $L('E-mail : ', 'Email: ', 'E-mail: ').self::truncate($cEmail, 36));
                $cy -= 12;
            }
            if ($cPhone !== '') {
                $cs .= $textAt('F1', 8.1, 316, $cy, $L('Téléphone : ', 'Phone: ', 'Telefono: ').self::truncate($cPhone, 30));
                $cy -= 12;
            }
            $cs .= $rgbFill(11, 92, 255).$textAt('F2', 7.8, 316, max($cardY + 9, $cy), $L('Projet : ', 'Project: ', 'Progetto: ').$calc['service_short'].' ('.$calc['tier_name'].')');
        } else {
            $cs .= $rgbFill(7, 22, 51).$textAt('F2', 10.2, 316, $cardY + 60, $L('Dirigeant / Porteur de projet', 'Project Owner / Executive', 'Titolare / Responsabile di progetto'));
            $cs .= $rgbFill(72, 92, 126);
            $cs .= $textAt('F1', 8.0, 316, $cardY + 45, $L('Configuration réalisée en temps réel sur notre', 'Configured in real time on our official', 'Configurazione creata in tempo reale sul nostro'));
            $cs .= $textAt('F1', 8.0, 316, $cardY + 33, $L('simulateur officiel primevisionsolutions.fr.', 'estimator at primevisionsolutions.fr.', 'simulatore ufficiale primevisionsolutions.fr.'));
            $cs .= $rgbFill(11, 92, 255).$textAt('F2', 8.0, 316, $cardY + 15, $L('Projet : ', 'Project: ', 'Progetto: ').$calc['service_label'].' · '.$calc['tier_name']);
        }

        // 4. BANDEAU SYNTHÈSE 3 PILIERS
        $stripY = 572.0;
        $stripH = 30.0;
        $pillW  = 168.0;
        $mp = $calc['maintenance'];
        $maintShort = $mp['price'] > 0
          ? $L('Forfait '.$mp['name'].' ('.$mp['price'].' € HT/mois)', $mp['name'].' Plan ('.$mp['price'].' € ex-VAT/mo)', 'Piano '.$mp['name'].' ('.$mp['price'].' € IVA escl./mese)')
          : $L('Autonomie (0 € / mois)', 'Self-managed (€0 / mo)', 'Autonomia (0 € / mese)');
        $pills = [
            [$L('EXPERTISE & PALIER', 'SPECIALTY & TIER', 'AMBITO & LIVELLO'), $calc['service_short'].' · '.$calc['tier_name']],
            [$L('DÉLAI PRÉVISIONNEL', 'ESTIMATED TIMELINE', 'TEMPISTICHE STIMATE'), $calc['delay_label'].' ('.($calc['urgency_key'] === 'fast' ? $L('Prioritaire', 'Priority', 'Prioritario') : 'Standard').')'],
            [$L('SUIVI & MAINTENANCE', 'ONGOING CARE', 'ASSISTENZA & MANUTENZIONE'), $maintShort],
        ];
        foreach ($pills as $pi => [$pKicker, $pVal]) {
            $px = 36.0 + $pi * ($pillW + 9.5);
            $cs .= $rgbFill(248, 250, 255).$rgbStrk(220, 231, 249)."0.6 w\n".$roundRect($px, $stripY, $pillW, $stripH, 6, 'B');
            $cs .= $rgbFill(96, 118, 156).$textAt('F2', 6.3, $px + 9, $stripY + 19.5, $pKicker);
            $cs .= $rgbFill(10, 30, 66).$textAt('F2', 7.8, $px + 9, $stripY + 7.5, self::truncate($pVal, 36));
        }

        // 5. TABLEAU DÉTAILLÉ DES PRESTATIONS SÉLECTIONNÉES
        $tblTop = 558.0;
        $thH = 23.0;
        $cs .= $rgbFill(8, 27, 62).$roundRect(36, $tblTop - $thH, 523, $thH, 6, 'f');
        $cs .= "36 {$f($tblTop - $thH)} 523 8 re f\n";
        $cs .= $rgbFill(255, 255, 255);
        $cs .= $textAt('F2', 7.6, 48, $tblTop - 14.5, $L('POSTE & PÉRIMÈTRE SÉLECTIONNÉ', 'SELECTED ITEM & SCOPE', 'VOCE & AMBITO SELEZIONATO'));
        $cs .= $textAt('F2', 7.6, 386, $tblTop - 14.5, $L('DÉLAI', 'TIMELINE', 'TEMPI'));
        $cs .= $textRight('F2', 7.6, 547, $tblTop - 14.5, $L('ESTIMATION HT', 'ESTIMATE (EX-VAT)', 'STIMA (IVA ESCL.)'), true);

        $rowY = $tblTop - $thH;
        $lines = $calc['lines'];
        $rowH = count($lines) > 7 ? 24.0 : 27.0;

        foreach ($lines as $idx => $line) {
            $ry = $rowY - $rowH;
            if ($idx % 2 === 1) {
                $cs .= $rgbFill(246, 249, 255)."36 {$f($ry)} 523 {$f($rowH)} re f\n";
            }
            $cs .= $rgbStrk(226, 235, 250)."0.5 w\n36 {$f($ry)} m 559 {$f($ry)} l S\n";

            $cs .= $rgbFill(10, 28, 62).$textAt('F2', 8.5, 48, $ry + $rowH - 11.2, self::truncate((string) $line['title'], 56));
            $cs .= $rgbFill(92, 112, 145).$textAt('F1', 7.2, 48, $ry + 4.8, self::truncate((string) $line['sub'], 72));

            $cs .= $rgbFill(58, 84, 128).$textAt('F1', 7.8, 386, $ry + ($rowH / 2) - 2.5, (string) $line['delay']);

            if ($line['min'] === 0 && $line['max'] === 0) {
                $cs .= $rgbFill(14, 138, 94).$textRight('F2', 8.3, 547, $ry + ($rowH / 2) - 2.5, $L('Inclus', 'Included', 'Incluso'), true);
            } else {
                $amtStr = ($line['min'] === $line['max'])
                  ? $fmtNum((int) $line['min'])
                  : $fmtNum((int) $line['min']).' – '.$fmtNum((int) $line['max']);
                $cs .= $rgbFill(8, 36, 82).$textRight('F2', 8.4, 547, $ry + ($rowH / 2) - 2.5, $amtStr, true);
            }

            $rowY = $ry;
        }

        $tblBodyH = ($tblTop - $thH) - $rowY;
        $cs .= $rgbStrk(214, 227, 248)."0.7 w\n36 {$f($rowY)} 523 {$f($tblBodyH)} re S\n";

        // 6. BLOC INFÉRIEUR : GARANTIES & NOTE À GAUCHE + CARTE TOTAUX À DROITE
        $sumTop = $rowY - 14.0;
        $sumH   = 134.0;
        $sumY   = max(60.0, $sumTop - $sumH);

        // Colonne gauche : Garanties incluses + Note éventuelle
        $cs .= $rgbFill(248, 250, 255).$rgbStrk(218, 230, 250)."0.7 w\n".$roundRect(36, $sumY, 266, $sumH, 8, 'B');
        $cs .= $rgbFill(11, 92, 255).$textAt('F2', 7.4, 48, $sumY + $sumH - 16, $L('GARANTIES & LIVRABLES INCLUS', 'INCLUDED GUARANTEES & DELIVERABLES', 'GARANZIE & DELIVERABLE INCLUSI'));

        $gy = $sumY + $sumH - 31;
        $pillars = array_slice((array) ($calc['included_pillars'] ?? []), 0, 4);
        foreach ($pillars as $pl) {
            $cs .= $rgbFill(11, 92, 255).$textAt('F2', 8.2, 48, $gy, '•');
            $cs .= $rgbFill(38, 58, 92).$textAt('F1', 7.8, 57, $gy, self::truncate((string) $pl, 47));
            $gy -= 13.5;
        }

        $note = trim((string) ($client['note'] ?? ''));
        if ($note !== '') {
            $cs .= $rgbStrk(220, 231, 249)."0.5 w\n48 {$f($gy + 4)} m 290 {$f($gy + 4)} l S\n";
            $cs .= $rgbFill(11, 92, 255).$textAt('F2', 7.0, 48, $gy - 7, $L('VOS PRÉCISIONS :', 'YOUR PROJECT NOTES:', 'LE TUE NOTE SUL PROGETTO:'));
            $words = preg_split('/\s+/u', $note, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $wLines = [''];
            foreach ($words as $wd) {
                $cur = $wLines[count($wLines) - 1];
                $cand = $cur === '' ? $wd : $cur.' '.$wd;
                if (mb_strlen($cand, 'UTF-8') <= 50) {
                    $wLines[count($wLines) - 1] = $cand;
                } else {
                    $wLines[] = self::truncate($wd, 50);
                }
            }
            $cs .= $rgbFill(62, 80, 112).$textAt('F3', 7.5, 48, $gy - 18, $wLines[0]);
            if (isset($wLines[1]) && $wLines[1] !== '') {
                $rest = implode(' ', array_slice($wLines, 1));
                $cs .= $textAt('F3', 7.5, 48, $gy - 28.5, self::truncate($rest, 52));
            }
        } else {
            $cs .= $rgbFill(16, 130, 88).$textAt('F2', 7.7, 48, $sumY + 12, $L('Devis définitif gratuit & sans engagement sous 48 h.', 'Free, no-obligation exact written quote within 48h.', 'Preventivo scritto definitivo gratuito e senza impegno entro 48h.'));
        }

        // Colonne droite : Carte exécutive Midnight Navy des totaux HT / TVA / TTC
        $cs .= "q\n".$roundRect(314, $sumY, 245, $sumH, 9, 'W n').$rgbFill(7, 22, 51)."314 {$f($sumY)} 245 {$f($sumH)} re f\n";
        $cs .= $rgbFill(11, 92, 255)."314 {$f($sumY + $sumH - 4)} 175 4 re f\n";
        $cs .= $rgbFill(0, 184, 255)."489 {$f($sumY + $sumH - 4)} 70 4 re f\nQ\n";

        $cs .= $rgbFill(142, 188, 255).$textAt('F2', 7.3, 328, $sumY + $sumH - 21, $L('FOURCHETTE BUDGÉTAIRE ESTIMÉE (HT)', 'ESTIMATED BUDGET RANGE (EX-VAT)', 'FASCIA DI BUDGET STIMATA (IVA ESCL.)'));
        $rangeHT = $fmtNum((int) $calc['min_ht']).' – '.$fmtNum((int) $calc['max_ht']).$L(' HT', ' ex-VAT', ' IVA escl.');
        $cs .= $rgbFill(255, 255, 255).$textAt('F2', 13.6, 328, $sumY + $sumH - 40, $rangeHT);

        $cs .= $rgbStrk(28, 56, 108)."0.6 w\n328 {$f($sumY + $sumH - 50)} m 545 {$f($sumY + $sumH - 50)} l S\n";

        $vatRange = $fmtNum((int) $calc['vat_min']).' – '.$fmtNum((int) $calc['vat_max']);
        $ttcRange = $fmtNum((int) $calc['min_ttc']).' – '.$fmtNum((int) $calc['max_ttc']).$L(' TTC', ' incl. VAT', ' IVA incl.');

        $cs .= $rgbFill(176, 199, 236).$textAt('F1', 8.0, 328, $sumY + $sumH - 65, $L('TVA indicative (20 %)', 'Indicative VAT (20%)', 'IVA indicativa (20%)'));
        $cs .= $textRight('F1', 8.0, 545, $sumY + $sumH - 65, $vatRange, false);

        $cs .= $rgbFill(92, 225, 255).$textAt('F2', 8.6, 328, $sumY + $sumH - 81, $L('Estimation TTC', 'Total incl. VAT', 'Totale IVA incl.'));
        $cs .= $textRight('F2', 8.6, 545, $sumY + $sumH - 81, $ttcRange, true);

        $cs .= $rgbFill(224, 236, 255).$textAt('F1', 8.0, 328, $sumY + $sumH - 99, $L('Délai estimatif', 'Estimated timeline', 'Tempistiche stimate'));
        $cs .= $textRight('F2', 8.2, 545, $sumY + $sumH - 99, (string) $calc['delay_label'], true);

        $maintVal = $mp['price'] > 0
          ? $fmtNum((int) $mp['price']).$L(' HT / mois', ' ex-VAT / mo', ' IVA escl./m')
          : $L('0 € / mois (optionnel)', '€0 / month (optional)', '0 € / mese (opzionale)');
        $cs .= $rgbFill(166, 198, 247).$textAt('F1', 7.8, 328, $sumY + 13, $L('Suivi mensuel', 'Monthly care', 'Assistenza mensile'));
        $cs .= $textRight('F2', 7.9, 545, $sumY + 13, $maintVal, true);

        if ($sumY >= 122.0) {
            $stY = 58.0;
            $stH = 48.0;
            $cs .= $rgbFill(245, 248, 255).$rgbStrk(214, 227, 248)."0.6 w\n".$roundRect(36, $stY, 523, $stH, 7, 'B');
            $cs .= $rgbFill(11, 92, 255).$textAt('F2', 6.8, 48, $stY + 34, $L('PROCHAINES ÉTAPES POUR VALIDER VOTRE DEVIS DÉFINITIF (GRATUIT & SANS ENGAGEMENT)', 'NEXT STEPS TO CONFIRM YOUR FIXED-PRICE QUOTE (FREE & NO OBLIGATION)', 'PROSSIMI PASSI PER CONFERMARE IL PREVENTIVO DEFINITIVO (GRATUITO E SENZA IMPEGNO)'));
            $steps = match ($lg) {
                'en' => [
                    ['1. Discovery call (30 min)',     'Review your goals & functional scope'],
                    ['2. Exact written fixed quote',   'Clear scope, milestones & mockups'],
                    ['3. Build & production launch',   '100% ownership of code & credentials'],
                ],
                'it' => [
                    ['1. Call conoscitiva (30 min)',   'Analisi dei tuoi obiettivi e perimetro'],
                    ['2. Preventivo scritto fisso',    'Perimetro, tappe e mockup chiari'],
                    ['3. Sviluppo e messa online',     '100% proprietà di codice e accessi'],
                ],
                default => [
                    ['1. Échange découverte (30 min)', 'Validation de vos besoins & objectifs'],
                    ['2. Devis écrit au prix exact',   'Périmètre, planning & maquettes clairs'],
                    ['3. Réalisation & mise en ligne', 'Code & accès 100 % votre propriété'],
                ],
            };
            foreach ($steps as $si => [$stTitle, $stSub]) {
                $sx = 48.0 + $si * 173.0;
                $cs .= $rgbFill(8, 28, 64).$textAt('F2', 7.7, $sx, $stY + 19, $stTitle);
                $cs .= $rgbFill(94, 114, 148).$textAt('F1', 7.0, $sx, $stY + 8, $stSub);
            }
        }

        // 7. PIED DE PAGE INSTITUTIONNEL
        $cs .= $rgbFill(244, 247, 253)."0 0 {$f($W)} 44 re f\n";
        $cs .= $rgbStrk(214, 226, 246)."0.7 w\n0 44 m {$f($W)} 44 l S\n";
        $cs .= $rgbFill(92, 110, 142);
        $cs .= $textAt('F1', 6.9, 36, 27, $L(
            'Document estimatif non contractuel généré depuis le simulateur officiel Prime Vision Solutions — Le prix exact est confirmé par devis écrit gratuit après cadrage.',
            'Non-binding indicative estimate generated via the official Prime Vision Solutions simulator — Exact fixed price confirmed by free written quote after scoping.',
            'Stima indicativa non vincolante generata dal simulatore ufficiale Prime Vision Solutions — Il prezzo fisso esatto è confermato tramite preventivo scritto gratuito.'
        ));
        $footContact = 'Prime Vision Solutions  ·  '.$addrLine.'  ·  '.$mailLine.($phoneVal !== '' ? '  ·  '.$L('Tél. ', 'Tel. ', 'Tel. ').$phoneVal : '').'  ·  SIRET 13049327300010  ·  VAT FR53130493273';
        $cs .= $rgbFill(56, 78, 116).$textAt('F2', 6.8, 36, 14, self::truncate($footContact, 148));

        $cs .= "Q\n";

        // Assemblage des objets PDF 1.4
        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[2] = '<< /Type /Pages /Kids [3 0 R] /Count 1 >>';

        $xObjRef = $logo !== null ? ' /XObject << /ImLogo 7 0 R >>' : '';
        $objects[3] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 '.$f($W).' '.$f($H).']'
          .' /Resources << /Font << /F1 4 0 R /F2 5 0 R /F3 6 0 R >>'.$xObjRef.' >>'
          .' /Contents 9 0 R >>';

        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[5] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $objects[6] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Oblique /Encoding /WinAnsiEncoding >>';

        if ($logo !== null) {
            $objects[7] = '<< /Type /XObject /Subtype /Image /Width '.$logo['w'].' /Height '.$logo['h']
              .' /ColorSpace /DeviceRGB /BitsPerComponent 8 /SMask 8 0 R /Filter /FlateDecode /Length '.strlen($logo['rgb'])." >>\nstream\n".$logo['rgb']."\nendstream";
            $objects[8] = '<< /Type /XObject /Subtype /Image /Width '.$logo['w'].' /Height '.$logo['h']
              .' /ColorSpace /DeviceGray /BitsPerComponent 8 /Filter /FlateDecode /Length '.strlen($logo['alpha'])." >>\nstream\n".$logo['alpha']."\nendstream";
        }

        $compContent = function_exists('gzcompress') ? (string) gzcompress($cs, 6) : $cs;
        $filterSpec  = function_exists('gzcompress') ? ' /Filter /FlateDecode' : '';
        $objects[9]  = '<<'.$filterSpec.' /Length '.strlen($compContent)." >>\nstream\n".$compContent."\nendstream";

        $infoTitle = self::winansi($L('Devis estimatif ', 'Budget Estimate ', 'Preventivo estimativo ').$ref.' - Prime Vision Solutions');
        $infoAuthor = self::winansi('Prime Vision Solutions (primevisionsolutions.fr)');
        $objects[10] = '<< /Title ('.$infoTitle.') /Author ('.$infoAuthor.') /Creator (Prime Vision Solutions) /CreationDate (D:'.date('YmdHis').') >>';

        ksort($objects);
        $maxObj = max(array_keys($objects));

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id." 0 obj\n".$body."\nendobj\n";
        }

        $xrefPos = strlen($pdf);
        $pdf .= "xref\n0 ".($maxObj + 1)."\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= $maxObj; $i++) {
            if (isset($offsets[$i])) {
                $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
            } else {
                $pdf .= "0000000000 65535 f \n";
            }
        }

        $pdf .= "trailer\n<< /Size ".($maxObj + 1)." /Root 1 0 R /Info 10 0 R >>\nstartxref\n".$xrefPos."\n%%EOF";
        return $pdf;
    }
}
