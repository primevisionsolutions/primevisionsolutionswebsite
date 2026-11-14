<?php

declare(strict_types=1);

namespace App\Audit;

require_once \dirname(__DIR__, 2).'/Cms/pdf-audit.php'; // constantes et façades historiques

/**
 * Bibliothèque migrée depuis src/Cms/pdf-audit.php (les fonctions historiques restent disponibles comme façades).
 */
final class AuditPdf
{
    /**
     * Découpe proprement une chaîne UTF-8 en lignes sans jamais couper un caractère accentué.
     *
     * @return list<string>
     */
    public static function wrapUtf8(string $text, int $maxChars, int $maxLines = 2): array
    {
        $clean = trim((string) preg_replace('/\s+/u', ' ', $text));
        if ($clean === '') {
            return [];
        }
        $words = preg_split('/\s+/u', $clean) ?: [];
        $lines = [];
        $cur   = '';
        foreach ($words as $w) {
            $cand = $cur === '' ? $w : $cur.' '.$w;
            if (mb_strlen($cand, 'UTF-8') <= $maxChars) {
                $cur = $cand;
            } else {
                if ($cur !== '') {
                    $lines[] = $cur;
                }
                $cur = mb_strlen($w, 'UTF-8') > $maxChars ? mb_substr($w, 0, $maxChars - 1, 'UTF-8').'…' : $w;
                if (count($lines) >= $maxLines) {
                    break;
                }
            }
        }
        if ($cur !== '' && count($lines) < $maxLines) {
            $lines[] = $cur;
        }
        return array_slice($lines, 0, $maxLines);
    }

    /**
     * Génère le binaire complet d'un rapport d'audit A4 PDF 1.4 aux couleurs Prime Vision Solutions.
     *
     * @param array<string,mixed> $report
     * @param array{name?:string,email?:string,company?:string} $client
     */
    public static function build(array $report, array $client = []): string
    {
        $lg = (string) ($report['lang'] ?? (function_exists('pvs_current_lang') ? \App\I18n\Languages::current() : 'fr'));
        if (!in_array($lg, ['en', 'it'], true)) {
            $lg = 'fr';
        }
        $L = static fn(string $fr, string $en, string $it): string => match ($lg) {
            'en' => $en, 'it' => $it, default => $fr
        };
        $pw = 595.28;
        $ph = 841.89;
        $ml = 40.0;
        $mr = 40.0;
        $cw = $pw - $ml - $mr; // 515.28 pt

        $logoPath = defined('PUBLIC_PATH') ? PUBLIC_PATH.'/assets/img/logo-full-dark.png' : '';
        $logo     = $logoPath !== '' ? \App\Simulator\QuotePdf::loadLogo($logoPath) : null;

        $ops = [];
        $f = static fn(float $n): string => rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.') ?: '0';

        $setFill = static function (int $r, int $g, int $b) use (&$ops, $f): void {
            $ops[] = $f($r / 255).' '.$f($g / 255).' '.$f($b / 255).' rg';
        };
        $setStroke = static function (int $r, int $g, int $b) use (&$ops, $f): void {
            $ops[] = $f($r / 255).' '.$f($g / 255).' '.$f($b / 255).' RG';
        };
        $rect = static function (float $x, float $y, float $w, float $h, string $mode = 'f') use (&$ops, $f): void {
            $ops[] = $f($x).' '.$f($y).' '.$f($w).' '.$f($h).' re '.$mode;
        };
        $roundRectPath = static function (float $x, float $y, float $w, float $h, float $r) use ($f): string {
            $r = min($r, $w / 2, $h / 2);
            $k = 0.5522847498 * $r;
            return implode(' ', [
                $f($x + $r).' '.$f($y).' m',
                $f($x + $w - $r).' '.$f($y).' l',
                $f($x + $w - $r + $k).' '.$f($y).' '.$f($x + $w).' '.$f($y + $r - $k).' '.$f($x + $w).' '.$f($y + $r).' c',
                $f($x + $w).' '.$f($y + $h - $r).' l',
                $f($x + $w).' '.$f($y + $h - $r + $k).' '.$f($x + $w - $r + $k).' '.$f($y + $h).' '.$f($x + $w - $r).' '.$f($y + $h).' c',
                $f($x + $r).' '.$f($y + $h).' l',
                $f($x + $r - $k).' '.$f($y + $h).' '.$f($x).' '.$f($y + $h - $r + $k).' '.$f($x).' '.$f($y + $h - $r).' c',
                $f($x).' '.$f($y + $r).' l',
                $f($x).' '.$f($y + $r - $k).' '.$f($x + $r - $k).' '.$f($y).' '.$f($x + $r).' '.$f($y).' c',
                'h',
            ]);
        };
        $roundRect = static function (float $x, float $y, float $w, float $h, float $r, string $mode = 'f') use (&$ops, $roundRectPath): void {
            $ops[] = $roundRectPath($x, $y, $w, $h, $r).' '.$mode;
        };
        $line = static function (float $x1, float $y1, float $x2, float $y2, float $lw = 0.6) use (&$ops, $f): void {
            $ops[] = $f($lw).' w '.$f($x1).' '.$f($y1).' m '.$f($x2).' '.$f($y2).' l S';
        };
        $estWidth = static function (string $txt, float $size, bool $bold = false): float {
            $len    = mb_strlen($txt, 'UTF-8');
            $narrow = preg_match_all('/[ilI1\.,:;!\|\s\'\-\(\)]/u', $txt);
            $wide   = preg_match_all('/[MW@#%&ŒÆGOQDU]/u', $txt);
            $caps   = preg_match_all('/[A-ZÀÂÄÉÈÊËÎÏÔÖÙÛÜÇ]/u', $txt);
            $eff    = $len - ($narrow * 0.42) + ($wide * 0.28) + ($caps * 0.14);
            return max(0.0, $eff * $size * ($bold ? 0.555 : 0.51));
        };
        $text = static function (string $font, float $size, float $x, float $y, string $str) use (&$ops, $f): void {
            $ops[] = 'BT /'.$font.' '.$f($size).' Tf 1 0 0 1 '.$f($x).' '.$f($y).' Tm ('.\App\Simulator\QuotePdf::winansi($str).') Tj ET';
        };
        $textRight = static function (string $font, float $size, float $rightX, float $y, string $str) use ($text, $estWidth): void {
            $bold = ($font === 'F2');
            $w = $estWidth($str, $size, $bold);
            $text($font, $size, $rightX - $w, $y, $str);
        };

        $scoreColor = static function (int $pct): array {
            if ($pct >= 80) {
                return [16, 185, 129];
            } // Émeraude
            if ($pct >= 62) {
                return [11, 92, 255];
            }  // Saphir
            if ($pct >= 45) {
                return [245, 158, 11];
            } // Ambre
            return [239, 68, 68];                  // Corail
        };

        // =========================================================================
        // 1. BANDEAU D'EN-TÊTE INSTITUTIONNEL (Midnight Navy #06122B)
        // =========================================================================
        $hdrH = 104.0;
        $hdrY = $ph - $hdrH; // 737.89
        $setFill(6, 18, 43);
        $rect(0, $hdrY, $pw, $hdrH, 'f');

        // Liseré lumineux dégradé simulé (Saphir + Cyan)
        $setFill(11, 92, 255);
        $rect(0, $hdrY, $pw * 0.68, 3.2, 'f');
        $setFill(0, 184, 255);
        $rect($pw * 0.68, $hdrY, $pw * 0.32, 3.2, 'f');

        if ($logo !== null) {
            $lw = 112.0;
            $lh = $lw * ($logo['h'] / max(1, $logo['w']));
            $lx = $ml;
            $ly = $hdrY + ($hdrH - $lh) / 2 + 2.0;
            $ops[] = 'q '.$f($lw).' 0 0 '.$f($lh).' '.$f($lx).' '.$f($ly).' cm /Im1 Do Q';
        } else {
            $setFill(255, 255, 255);
            $text('F2', 17, $ml, $hdrY + 60, SITE);
            $setFill(138, 178, 255);
            $text('F1', 9, $ml, $hdrY + 44, $L('Agence digitale — Sites web, E-commerce, Applications & IA', 'Digital Agency — Websites, E-Commerce, Custom Apps & AI', 'Agenzia digitale — Siti web, E-Commerce, Applicazioni & IA'));
        }

        // Badge supérieur droit
        $badgeW = 204.0;
        $badgeH = 22.0;
        $badgeX = $pw - $mr - $badgeW;
        $badgeY = $ph - 35.0;
        $setFill(14, 42, 98);
        $setStroke(45, 122, 255);
        $ops[] = '0.8 w';
        $roundRect($badgeX, $badgeY, $badgeW, $badgeH, 11.0, 'B');
        $setFill(165, 206, 255);
        $textRight('F2', 8.0, $badgeX + $badgeW - 14, $badgeY + 7.5, $L('RAPPORT D’AUDIT WEB & SEO', 'WEB & SEO AUDIT REPORT', 'REPORT AUDIT WEB & SEO'));

        $ref   = (string) ($report['ref'] ?? ('AUD-'.date('Ymd')));
        $dateS = (string) ($report['generated_at'] ?? ($lg === 'en' ? date('Y-m-d') : date('d/m/Y')));
        $setFill(255, 255, 255);
        $textRight('F2', 12.2, $pw - $mr, $hdrY + 46, $L('Réf. ', 'Ref. ', 'Rif. ').$ref);
        $setFill(184, 202, 232);
        $textRight('F1', 8.5, $pw - $mr, $hdrY + 31, $L('Analysé le ', 'Audited on ', 'Analizzato il ').$dateS);
        $setFill(125, 211, 252);
        $textRight('F2', 8.5, $pw - $mr, $hdrY + 17, \App\Simulator\QuotePdf::truncate((string) ($report['host'] ?? ''), 42));

        // =========================================================================
        // 2. BLOC ÉDITEUR PRIME VISION SOLUTIONS & VERDICT GLOBAL DU SITE
        // =========================================================================
        $cardTop = $hdrY - 14.0; // 723.89
        $cardH   = 88.0;
        $cardY   = $cardTop - $cardH; // 635.89
        $colGap  = 14.0;
        $colW    = ($cw - $colGap) / 2; // 250.64

        // Carte gauche : Coordonnées Prime Vision Solutions
        $setFill(246, 249, 255);
        $setStroke(218, 228, 245);
        $ops[] = '0.75 w';
        $roundRect($ml, $cardY, $colW, $cardH, 8.0, 'B');

        $setFill(11, 92, 255);
        $text('F2', 7.3, $ml + 13, $cardY + $cardH - 15, $L('AUDIT RÉALISÉ PAR', 'AUDIT PERFORMED BY', 'AUDIT ESEGUITO DA'));
        $setFill(10, 22, 48);
        $text('F2', 10.5, $ml + 13, $cardY + $cardH - 29, SITE);

        $phoneLine = (defined('PHONE') && trim((string) PHONE) !== '')
          ? $L('Tél. : ', 'Tel.: ', 'Tel.: ').trim((string) PHONE)
          : $L('Tél. : Sur rendez-vous (réponse sous 24 h)', 'Tel.: By appointment (reply within 24h)', 'Tel.: Su appuntamento (risposta entro 24h)');

        $setFill(64, 80, 110);
        $text('F1', 8.1, $ml + 13, $cardY + $cardH - 43, \App\Simulator\QuotePdf::truncate(ADDR_STREET.', '.ADDR_CITY, 46));
        $text('F1', 8.1, $ml + 13, $cardY + $cardH - 55, $L('E-mail : ', 'Email: ', 'E-mail: ').MAIL);
        $text('F1', 8.1, $ml + 13, $cardY + $cardH - 67, $phoneLine);
        $setFill(100, 116, 145);
        $text('F1', 7.4, $ml + 13, $cardY + $cardH - 79, 'Web : primevisionsolutions.fr  •  SIRET : 130 493 273 00010');

        // Carte droite : Site analysé & Score Global
        $rx = $ml + $colW + $colGap;
        $setFill(255, 255, 255);
        $setStroke(218, 228, 245);
        $roundRect($rx, $cardY, $colW, $cardH, 8.0, 'B');

        $globalScore = (int) ($report['score'] ?? 0);
        $grade       = (string) ($report['grade'] ?? 'B');
        $verdict     = (string) ($report['verdict'] ?? $L('Diagnostic complet', 'Full diagnosis', 'Diagnosi completa'));
        [$sr, $sg, $sb] = $scoreColor($globalScore);

        $setFill(11, 92, 255);
        $text('F2', 7.3, $rx + 13, $cardY + $cardH - 15, $L('SITE AUDITÉ & SCORE GLOBAL', 'AUDITED WEBSITE & OVERALL SCORE', 'SITO ANALIZZATO & PUNTEGGIO GLOBALE'));

        // Pastille score à droite dans la carte
        $sbW = 68.0;
        $sbH = 44.0;
        $sbX = $rx + $colW - $sbW - 12.0;
        $sbY = $cardY + $cardH - $sbH - 12.0;
        $setFill($sr, $sg, $sb);
        $roundRect($sbX, $sbY, $sbW, $sbH, 7.0, 'f');
        $setFill(255, 255, 255);
        $textRight('F2', 15.5, $sbX + $sbW - 9, $sbY + 23, $globalScore.'/100');
        $textRight('F2', 7.8, $sbX + $sbW - 9, $sbY + 9, $L('GRADE ', 'GRADE ', 'GRADO ').$grade);

        $setFill(10, 22, 48);
        $text('F2', 9.4, $rx + 13, $cardY + $cardH - 29, \App\Simulator\QuotePdf::truncate((string) ($report['url'] ?? ''), 34));
        $setFill($sr, $sg, $sb);
        $text('F2', 8.3, $rx + 13, $cardY + $cardH - 43, \App\Simulator\QuotePdf::truncate($verdict, 37));

        $techStr = implode(', ', array_slice((array) ($report['tech_stack'] ?? []), 0, 3));
        $setFill(64, 80, 110);
        $text('F1', 7.8, $rx + 13, $cardY + $cardH - 57, \App\Simulator\QuotePdf::truncate('Stack: '.($techStr !== '' ? $techStr : $L('Web standard', 'Standard web', 'Web standard')), 40));

        $cName = trim((string) ($client['name'] ?? ''));
        $cMail = trim((string) ($client['email'] ?? ''));
        $destLine = $cName !== ''
          ? $L('Destinataire : ', 'Prepared for: ', 'Preparato per: ').$cName.($cMail !== '' ? ' ('.$cMail.')' : '')
          : $L('Rapport généré en ligne sur primevisionsolutions.fr', 'Generated online on primevisionsolutions.fr', 'Report generato online su primevisionsolutions.fr');
        $setFill(100, 116, 145);
        $text('F1', 7.5, $rx + 13, $cardY + $cardH - 72, \App\Simulator\QuotePdf::truncate($destLine, 54));

        // =========================================================================
        // 3. QUATRE INDICATEURS TECHNIQUES CLÉS
        // =========================================================================
        $sumY = $cardY - 44.0; // 591.89
        $sumH = 33.0;
        $pGap = 9.0;
        $pw4  = ($cw - 3 * $pGap) / 4;

        $totalChecks = count((array) ($report['checks'] ?? []));
        $passChecks  = (int) ($report['counts']['pass'] ?? 0);
        $isHttps     = !empty($report['metrics']['https']);
        $ttfbMs      = (int) ($report['metrics']['ttfb_ms'] ?? 0);
        $htmlKb      = (int) ($report['metrics']['html_kb'] ?? 0);

        $pills = match ($lg) {
            'en' => [
                ['SERVER SPEED (TTFB)',  $ttfbMs.' ms'],
                ['HTTPS SECURITY',       $isHttps ? 'Active & encrypted' : 'Not secure'],
                ['CHECKS PASSED',        $passChecks.' / '.max(1, $totalChecks).' items'],
                ['INITIAL HTML WEIGHT',  $htmlKb.' KB'],
            ],
            'it' => [
                ['TEMPO SERVER (TTFB)',  $ttfbMs.' ms'],
                ['SICUREZZA HTTPS',      $isHttps ? 'Attivo & cifrato' : 'Non sicuro'],
                ['CONTROLLI SUPERATI',   $passChecks.' / '.max(1, $totalChecks).' punti'],
                ['PESO HTML INIZIALE',   $htmlKb.' KB'],
            ],
            default => [
                ['TEMPS SERVEUR (TTFB)', $ttfbMs.' ms'],
                ['SÉCURITÉ HTTPS',       $isHttps ? 'Actif & chiffré' : 'Non sécurisé'],
                ['CONTRÔLES VALIDÉS',    $passChecks.' / '.max(1, $totalChecks).' points'],
                ['POIDS HTML INITIAL',   $htmlKb.' Ko'],
            ],
        };

        foreach ($pills as $idx => [$plbl, $pval]) {
            $px = $ml + $idx * ($pw4 + $pGap);
            $setFill(240, 245, 255);
            $setStroke(205, 221, 248);
            $ops[] = '0.6 w';
            $roundRect($px, $sumY, $pw4, $sumH, 6.0, 'B');
            $setFill(11, 92, 255);
            $text('F2', 6.6, $px + 9, $sumY + 21.5, $plbl);
            $setFill(10, 22, 48);
            $text('F2', 8.8, $px + 9, $sumY + 8.5, \App\Simulator\QuotePdf::truncate($pval, 22));
        }

        // =========================================================================
        // 4. SCORES PAR PILIER AVEC BARRES DE PROGRESSION VECTORIELLES
        // =========================================================================
        $pilTop = $sumY - 12.0; // 579.89
        $pilH   = 134.0;
        $pilY   = $pilTop - $pilH; // 445.89

        $setFill(255, 255, 255);
        $setStroke(218, 228, 245);
        $ops[] = '0.75 w';
        $roundRect($ml, $pilY, $cw, $pilH, 8.0, 'B');

        $setFill(11, 92, 255);
        $text('F2', 7.8, $ml + 14, $pilTop - 16, $L('PERFORMANCE PAR PILIER STRATÉGIQUE (SUR 100 POINTS CUMULÉS)', 'PERFORMANCE BY STRATEGIC PILLAR (OUT OF 100 CUMULATIVE POINTS)', 'PERFORMANCE PER PILASTRO STRATEGICO (SU 100 PUNTI COMPLESSIVI)'));

        $pillars = (array) ($report['pillars'] ?? []);
        $rowY = $pilTop - 35.0;
        $barX = $ml + 185.0;
        $barW = 225.0;
        foreach ($pillars as $p) {
            $pct = max(0, min(100, (int) ($p['pct'] ?? 0)));
            [$br, $bg, $bb] = $scoreColor($pct);

            $setFill(15, 28, 56);
            $text('F2', 8.4, $ml + 14, $rowY, \App\Simulator\QuotePdf::truncate((string) ($p['label'] ?? ''), 34));

            // Piste de barre
            $setFill(232, 240, 252);
            $roundRect($barX, $rowY - 1.5, $barW, 7.5, 3.7, 'f');

            // Remplissage
            $fillW = max(7.5, ($barW * $pct) / 100.0);
            if ($pct > 0) {
                $setFill($br, $bg, $bb);
                $roundRect($barX, $rowY - 1.5, $fillW, 7.5, 3.7, 'f');
            }

            $scoreTxt = sprintf('%d / %d %s (%d %%)', (int) ($p['score'] ?? 0), (int) ($p['max'] ?? 20), $L('pts', 'pts', 'pt'), $pct);
            $setFill(35, 52, 84);
            $textRight('F2', 8.1, $ml + $cw - 14, $rowY, $scoreTxt);

            $rowY -= 21.0;
        }

        // =========================================================================
        // 5. PLAN D'ACTION PRIORITAIRE (TOP CONSTATS & RECOMMANDATIONS)
        // =========================================================================
        $actTop = $pilY - 12.0; // 433.89
        $actH   = 236.0;
        $actY   = $actTop - $actH; // 197.89

        $setFill(252, 253, 255);
        $setStroke(218, 228, 245);
        $ops[] = '0.75 w';
        $roundRect($ml, $actY, $cw, $actH, 8.0, 'B');

        // En-tête sombre de section
        $ops[] = 'q '.$roundRectPath($ml, $actY, $cw, $actH, 8.0).' W n';
        $setFill(10, 25, 58);
        $rect($ml, $actTop - 24.0, $cw, 24.0, 'f');
        $ops[] = 'Q';
        $setFill(255, 255, 255);
        $text('F2', 7.8, $ml + 14, $actTop - 15.5, $L('PLAN D’ACTION PRIORITAIRE & AXES D’OPTIMISATION IDENTIFIÉS', 'PRIORITY ACTION PLAN & IDENTIFIED OPTIMIZATION LEVERS', 'PIANO D’AZIONE PRIORITARIO & LEVE DI OTTIMIZZAZIONE IDENTIFICATE'));
        $setFill(165, 206, 255);
        $textRight('F2', 7.4, $ml + $cw - 14, $actTop - 15.5, $L('CLASSÉS PAR IMPACT COMMERCIAL', 'RANKED BY BUSINESS IMPACT', 'ORDINATI PER IMPATTO COMMERCIALE'));

        $items = (array) ($report['priorities'] ?? []);
        if (count($items) < 5) {
            foreach ((array) ($report['checks'] ?? []) as $chk) {
                if (($chk['status'] ?? '') === 'pass') {
                    $items[] = $chk;
                    if (count($items) >= 5) {
                        break;
                    }
                }
            }
        }
        $items = array_slice($items, 0, 5);

        $iy = $actTop - 42.0;
        foreach ($items as $idx => $it) {
            $st = (string) ($it['status'] ?? 'warn');
            if ($st === 'fail') {
                $bBg = [254, 226, 226];
                $bFg = [185, 28, 28];
                $bTxt = $L('PRIORITÉ', 'PRIORITY', 'PRIORITÀ');
            } elseif ($st === 'warn') {
                $bBg = [254, 243, 199];
                $bFg = [180, 83, 9];
                $bTxt = $L('À OPTIMISER', 'OPTIMIZE', 'DA OTTIMIZZARE');
            } else {
                $bBg = [209, 250, 229];
                $bFg = [6, 95, 70];
                $bTxt = $L('VALIDÉ', 'PASSED', 'SUPERATO');
            }

            $setFill($bBg[0], $bBg[1], $bBg[2]);
            $roundRect($ml + 12, $iy - 3.5, 62.0, 13.5, 4.0, 'f');
            $setFill($bFg[0], $bFg[1], $bFg[2]);
            $text('F2', 6.5, $ml + 17, $iy + 0.5, $bTxt);

            $titleLine = (string) ($it['title'] ?? '').' — '.(string) ($it['value'] ?? '');
            $setFill(12, 24, 52);
            $text('F2', 8.5, $ml + 82, $iy + 0.5, \App\Simulator\QuotePdf::truncate($titleLine, 68));

            $pillarTag = mb_strtoupper((string) ($it['pillar_lbl'] ?? ''), 'UTF-8');
            $setFill(100, 116, 145);
            $textRight('F2', 6.8, $ml + $cw - 14, $iy + 0.5, $pillarTag);

            $advLines = self::wrapUtf8((string) ($it['advice'] ?? ''), 92, 2);
            $setFill(72, 88, 118);
            foreach ($advLines as $li => $al) {
                $text('F1', 7.6, $ml + 82, $iy - 10.5 - ($li * 9.5), $al);
            }

            if ($idx < count($items) - 1) {
                $setStroke(233, 239, 250);
                $line($ml + 12, $iy - 24.5, $ml + $cw - 12, $iy - 24.5, 0.5);
            }
            $iy -= 41.0;
        }

        // =========================================================================
        // 6. SOLUTIONS RECOMMANDÉES & PROCHAINES ÉTAPES
        // =========================================================================
        $ctaTop = $actY - 12.0; // 185.89
        $ctaH   = 118.0;
        $ctaY   = $ctaTop - $ctaH; // 67.89

        $setFill(6, 18, 43);
        $roundRect($ml, $ctaY, $cw, $ctaH, 8.0, 'f');

        // Barre d'accent saphir clippée
        $ops[] = 'q '.$roundRectPath($ml, $ctaY, $cw, $ctaH, 8.0).' W n';
        $setFill(11, 92, 255);
        $rect($ml, $ctaTop - 3.0, $cw, 3.0, 'f');
        $ops[] = 'Q';

        $setFill(125, 211, 252);
        $text('F2', 7.5, $ml + 14, $ctaTop - 16, $L('ACCOMPAGNEMENT SUR MESURE PRIME VISION SOLUTIONS', 'CUSTOM ENGINEERING BY PRIME VISION SOLUTIONS', 'AFFIANCAMENTO SU MISURA PRIME VISION SOLUTIONS'));
        $setFill(255, 255, 255);
        $text('F2', 10.2, $ml + 14, $ctaTop - 30, $L('Transformez ces axes d’amélioration en nouveaux clients', 'Turn these optimization levers into new customers', 'Trasforma queste leve di ottimizzazione in nuovi clienti'));

        $recs = array_slice((array) ($report['recommendations'] ?? []), 0, 2);
        $ry = $ctaTop - 46.0;
        foreach ($recs as $rec) {
            $priceStr = number_format((int) ($rec['from_eur'] ?? 890), 0, ',', ' ').' €'.((string) ($rec['unit'] ?? '')).$L(' HT', ' ex-VAT', ' IVA escl.');
            $setFill(56, 189, 248);
            $text('F2', 8.1, $ml + 14, $ry, '• '.\App\Simulator\QuotePdf::truncate((string) ($rec['title'] ?? ''), 44).' ('.$L('dès ', 'from ', 'da ').$priceStr.')');
            $setFill(203, 218, 244);
            $text('F1', 7.5, $ml + 22, $ry - 10.5, \App\Simulator\QuotePdf::truncate((string) ($rec['reason'] ?? ''), 110));
            $ry -= 24.5;
        }

        $setStroke(28, 52, 98);
        $line($ml + 14, $ctaY + 22, $ml + $cw - 14, $ctaY + 22, 0.5);
        $setFill(165, 206, 255);
        $text('F2', 7.6, $ml + 14, $ctaY + 9, $L('Devis gratuit sous 24 h : ', 'Free quote within 24h: ', 'Preventivo gratuito entro 24h: ').'primevisionsolutions.fr/simulateur  •  '.MAIL);
        $setFill(255, 255, 255);
        $textRight('F2', 7.6, $ml + $cw - 14, $ctaY + 9, $L('Appel conseil 20 min offert', 'Free 20-min advisory call', 'Call consultiva di 20 min gratuita'));

        // =========================================================================
        // 7. PIED DE PAGE INSTITUTIONNEL
        // =========================================================================
        $footY = 26.0;
        $setStroke(215, 225, 242);
        $line($ml, $footY + 18, $pw - $mr, $footY + 18, 0.5);

        $legal = SITE.' — '.ADDR_STREET.', '.ADDR_CITY.' — '.MAIL.' — SIRET 130 493 273 00010 — '.$L('TVA', 'VAT', 'P.IVA UE').' FR53130493273';
        $setFill(115, 128, 154);
        $text('F1', 6.9, $ml, $footY + 6, \App\Simulator\QuotePdf::truncate($legal, 148));
        $textRight('F2', 7.0, $pw - $mr, $footY + 6, 'Page 1 / 1');

        // =========================================================================
        // ASSEMBLAGE BINAIRE PDF 1.4
        // =========================================================================
        $contentStream = implode("\n", $ops);
        $compressedContent = function_exists('gzcompress') ? gzcompress($contentStream, 6) : false;

        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[2] = '<< /Type /Pages /Kids [3 0 R] /Count 1 >>';

        $xObjRef = $logo !== null ? ' /XObject << /Im1 7 0 R >>' : '';
        $objects[3] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 '.$f($pw).' '.$f($ph).']'
          .' /Resources << /Font << /F1 4 0 R /F2 5 0 R >>'.$xObjRef.' >>'
          .' /Contents 6 0 R >>';

        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[5] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

        if (is_string($compressedContent)) {
            $objects[6] = '<< /Length '.strlen($compressedContent)." /Filter /FlateDecode >>\nstream\n".$compressedContent."\nendstream";
        } else {
            $objects[6] = '<< /Length '.strlen($contentStream)." >>\nstream\n".$contentStream."\nendstream";
        }

        if ($logo !== null) {
            $objects[7] = '<< /Type /XObject /Subtype /Image /Width '.$logo['w'].' /Height '.$logo['h']
              .' /ColorSpace /DeviceRGB /BitsPerComponent 8 /SMask 8 0 R /Filter /FlateDecode /Length '.strlen($logo['rgb'])." >>\nstream\n".$logo['rgb']."\nendstream";
            $objects[8] = '<< /Type /XObject /Subtype /Image /Width '.$logo['w'].' /Height '.$logo['h']
              .' /ColorSpace /DeviceGray /BitsPerComponent 8 /Filter /FlateDecode /Length '.strlen($logo['alpha'])." >>\nstream\n".$logo['alpha']."\nendstream";
        }

        $infoId = $logo !== null ? 9 : 7;
        $pdfTitle = \App\Simulator\QuotePdf::winansi($L('Rapport Audit Web ', 'Web Audit Report ', 'Report Audit Web ').$ref.' - '.SITE);
        $objects[$infoId] = '<< /Title ('.$pdfTitle.') /Author ('.\App\Simulator\QuotePdf::winansi(SITE).') /Creator (Prime Vision Solutions Audit Engine) /CreationDate (D:'.date('YmdHis').') >>';

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        ksort($objects);
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id." 0 obj\n".$body."\nendobj\n";
        }

        $xrefPos = strlen($pdf);
        $maxId   = max(array_keys($objects));
        $pdf .= "xref\n0 ".($maxId + 1)."\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= $maxId; $i++) {
            $off = $offsets[$i] ?? 0;
            $pdf .= sprintf('%010d 00000 n ', $off)."\n";
        }

        $pdf .= "trailer\n<< /Size ".($maxId + 1).' /Root 1 0 R /Info '.$infoId." 0 R >>\n";
        $pdf .= "startxref\n".$xrefPos."\n%%EOF";

        return $pdf;
    }
}
