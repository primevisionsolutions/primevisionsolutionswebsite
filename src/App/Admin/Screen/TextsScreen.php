<?php

declare(strict_types=1);

namespace App\Admin\Screen;

use App\Admin\AdminScreen;
use App\Http\Request;
use App\Http\Response;

/**
 * Administration — Textes du site (/admin/texts.php).
 * Traitement de l'écran ; l'affichage est dans resources/views/admin/texts.php.
 */
final class TextsScreen extends AdminScreen
{
    protected const ACCESS = self::ACCESS_LOGIN;
    protected const VIEW = 'admin/texts';

    /** @return Response|array<string, mixed> */
    protected function process(Request $request): Response|array
    {
        // Initialise les textes par défaut manquants en base (sans écraser les modifications de l'admin)
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            \App\I18n\SiteTexts::seedDefaults('fr');
        }

        $activeLangs = \App\I18n\Languages::active();
        $editLang = strtolower(trim((string) ($_GET['lang'] ?? $_POST['lang'] ?? 'fr')));
        if (!isset($activeLangs[$editLang])) {
            $editLang = 'fr';
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $editLang !== 'fr') {
            \App\I18n\SiteTexts::seedDefaults($editLang);
        }

        $reg = \App\I18n\SiteTexts::registry();
        $regSections = $reg['sections'] ?? [];

        $allTabs = ['catalog' => 'Prix & Catalogue des offres'];
        foreach ($regSections as $sk => $secMeta) {
            $allTabs[$sk] = (string) ($secMeta['title'] ?? $secMeta['label'] ?? $sk);
            if ($sk === 'services') {
                $allTabs['svc_details'] = 'Fiches détaillées des 8 services';
            }
        }

        $section = (string) ($_GET['section'] ?? $_POST['section'] ?? 'catalog');
        if (!isset($allTabs[$section])) {
            $section = 'catalog';
        }

        // Chargement du catalogue brut (canonique FR + prix HT entiers) et des 8 fiches services brutes
        $rawCat = $GLOBALS['__pvs_raw_catalog'] ?? require CONFIG_PATH.'/catalog.php';
        $svcRaw = [];
        require CONTENT_PATH.'/services-content.php'; // remplit $svc
        $svcRaw = $svc;
        $svcEnRaw = $editLang !== 'fr' ? \App\I18n\ContentTranslations::builtinServicesDetail($editLang) : [];

        $frDb   = \App\I18n\SiteTexts::storedTexts('fr');
        $langDb = $editLang === 'fr' ? $frDb : \App\I18n\SiteTexts::storedTexts($editLang);

        // Récupération de la valeur de référence française et de la valeur en cours d'édition
        $catEnDefs = $reg['catalog_defaults'][$editLang] ?? [];
        $valOf = static function (string $key, string $frFallback = '', string $langFallback = '') use ($editLang, $frDb, $langDb): array {
            $frVal = (isset($frDb[$key]) && $frDb[$key] !== '') ? $frDb[$key] : $frFallback;
            if ($editLang === 'fr') {
                return [$frVal, $frVal];
            }
            $cur = $langDb[$key] ?? $langFallback;
            return [$cur, $frVal];
        };

        // Traitement de l'enregistrement (texte brut strict + prix entiers HT uniquement)
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrf_ok()) {
                flash('Session expirée : réessayez.', 'err');
                return $this->redirect('/admin/texts.php?section='.urlencode($section).'&lang='.urlencode($editLang));
            }

            $act = (string) ($_POST['act'] ?? 'save');

            // Réinitialisation d'une section aux valeurs d'origine
            if ($act === 'reset_section') {
                $clear = [];
                if ($section === 'catalog') {
                    foreach ($rawCat['services'] as $c => $s) {
                        $clear["cat.svc.$c.name"] = '';
                        $clear["cat.svc.$c.desc"] = '';
                        foreach ($s[2] as $pi => $_) {
                            $clear["cat.svc.$c.pt.$pi"] = '';
                        }
                    }
                    foreach ($rawCat['tarifs'] as $c => [$u, $offs]) {
                        $clear["cat.trf.$c.unit"] = '';
                        foreach ($offs as $oi => $o) {
                            $clear["cat.trf.$c.$oi.name"] = '';
                            $clear["cat.trf.$c.$oi.delay"] = '';
                            foreach ($o[3] as $fi => $_) {
                                $clear["cat.trf.$c.$oi.ft.$fi"] = '';
                            }
                        }
                    }
                    foreach ($rawCat['faq'] as $qi => $_) {
                        $clear["cat.faq.$qi.q"] = '';
                        $clear["cat.faq.$qi.a"] = '';
                    }
                    if ($editLang === 'fr') {
                        $origCat = require CONFIG_PATH.'/catalog.php';
                        $origCat['projects'] = $rawCat['projects'] ?? [];
                        \App\Cms\CmsStore::save('catalog.json', $origCat);
                        $GLOBALS['__pvs_raw_catalog'] = $origCat;
                    }
                } elseif ($section === 'svc_details') {
                    foreach ($svcRaw as $c => $sc) {
                        foreach (['title','desc','h1','h2','imgAlt'] as $f) {
                            $clear["svcd.$c.$f"] = '';
                        }
                        foreach (($sc['intro'] ?? []) as $i => $_) {
                            $clear["svcd.$c.intro.$i"] = '';
                        }
                        foreach (($sc['who'] ?? []) as $i => $_) {
                            $clear["svcd.$c.who.$i"] = '';
                        }
                        foreach (($sc['inc'] ?? []) as $i => $_) {
                            $clear["svcd.$c.inc.$i.t"] = '';
                            $clear["svcd.$c.inc.$i.d"] = '';
                        }
                        foreach (($sc['how'] ?? []) as $i => $_) {
                            $clear["svcd.$c.how.$i.t"] = '';
                            $clear["svcd.$c.how.$i.d"] = '';
                        }
                        foreach (($sc['faq'] ?? []) as $i => $_) {
                            $clear["svcd.$c.faq.$i.q"] = '';
                            $clear["svcd.$c.faq.$i.a"] = '';
                        }
                    }
                } elseif (isset($regSections[$section]['groups'])) {
                    foreach ($regSections[$section]['groups'] as $grpFields) {
                        if (!is_array($grpFields)) {
                            continue;
                        }
                        foreach ($grpFields as $fk => $_) {
                            $clear[$fk] = '';
                        }
                    }
                }
                if ($clear) {
                    \App\I18n\SiteTexts::save($editLang, $clear);
                    \App\I18n\SiteTexts::seedDefaults($editLang);
                }
                flash('Section « '.$allTabs[$section].' » réinitialisée aux valeurs par défaut ('.strtoupper($editLang).').');
                return $this->redirect('/admin/texts.php?section='.urlencode($section).'&lang='.urlencode($editLang));
            }

            // Enregistrement standard
            $toSave = [];

            if ($section === 'catalog') {
                $catUpdated = $rawCat;
                $inSvc  = is_array($_POST['svc'] ?? null) ? $_POST['svc'] : [];
                $inTrf  = is_array($_POST['trf'] ?? null) ? $_POST['trf'] : [];
                $inPrc  = is_array($_POST['price'] ?? null) ? $_POST['price'] : [];
                $inFaq  = is_array($_POST['faq'] ?? null) ? $_POST['faq'] : [];

                foreach ($catUpdated['services'] as $c => $s) {
                    $nm = \App\I18n\SiteTexts::cleanPlainText((string) ($inSvc[$c]['name'] ?? ''), false, 80);
                    $ds = \App\I18n\SiteTexts::cleanPlainText((string) ($inSvc[$c]['desc'] ?? ''), false, 300);
                    if ($nm !== '' || $editLang !== 'fr') {
                        $toSave["cat.svc.$c.name"] = $nm;
                    }
                    if ($ds !== '' || $editLang !== 'fr') {
                        $toSave["cat.svc.$c.desc"] = $ds;
                    }
                    if ($editLang === 'fr') {
                        if ($nm !== '') {
                            $catUpdated['services'][$c][0] = $nm;
                        }
                        if ($ds !== '') {
                            $catUpdated['services'][$c][1] = $ds;
                        }
                    }
                    foreach ($s[2] as $pi => $oldPt) {
                        $pt = \App\I18n\SiteTexts::cleanPlainText((string) ($inSvc[$c]['pt'][$pi] ?? ''), false, 140);
                        if ($pt !== '' || $editLang !== 'fr') {
                            $toSave["cat.svc.$c.pt.$pi"] = $pt;
                        }
                        if ($editLang === 'fr' && $pt !== '') {
                            $catUpdated['services'][$c][2][$pi] = $pt;
                        }
                    }
                }

                foreach ($catUpdated['tarifs'] as $c => [$unit, $offers]) {
                    if ($unit !== '') {
                        $uVal = \App\I18n\SiteTexts::cleanPlainText((string) ($inTrf[$c]['unit'] ?? ''), false, 24);
                        if ($editLang !== 'fr') {
                            $toSave["cat.trf.$c.unit"] = $uVal;
                        }
                    }
                    foreach ($offers as $oi => $o) {
                        // Prix entier HT (partagé toutes langues, strictement numérique, aucun style modifiable)
                        if (isset($inPrc[$c][$oi])) {
                            $digits = preg_replace('/[^0-9]/', '', (string) $inPrc[$c][$oi]);
                            if ($digits !== '') {
                                $catUpdated['tarifs'][$c][1][$oi][1] = min(1000000, max(0, (int) $digits));
                            }
                        }
                        $oName  = \App\I18n\SiteTexts::cleanPlainText((string) ($inTrf[$c][$oi]['name'] ?? ''), false, 60);
                        $oDelay = \App\I18n\SiteTexts::cleanPlainText((string) ($inTrf[$c][$oi]['delay'] ?? ''), false, 50);
                        if ($oName !== '' || $editLang !== 'fr') {
                            $toSave["cat.trf.$c.$oi.name"] = $oName;
                        }
                        $toSave["cat.trf.$c.$oi.delay"] = $oDelay;
                        if ($editLang === 'fr') {
                            if ($oName !== '') {
                                $catUpdated['tarifs'][$c][1][$oi][0] = $oName;
                            }
                            $catUpdated['tarifs'][$c][1][$oi][2] = $oDelay;
                        }
                        foreach ($o[3] as $fi => $oldFt) {
                            $ft = \App\I18n\SiteTexts::cleanPlainText((string) ($inTrf[$c][$oi]['ft'][$fi] ?? ''), false, 140);
                            if ($ft !== '' || $editLang !== 'fr') {
                                $toSave["cat.trf.$c.$oi.ft.$fi"] = $ft;
                            }
                            if ($editLang === 'fr' && $ft !== '') {
                                $catUpdated['tarifs'][$c][1][$oi][3][$fi] = $ft;
                            }
                        }
                    }
                }

                foreach ($catUpdated['faq'] as $qi => $qa) {
                    $fq = \App\I18n\SiteTexts::cleanPlainText((string) ($inFaq[$qi]['q'] ?? ''), false, 220);
                    $fa = \App\I18n\SiteTexts::cleanPlainText((string) ($inFaq[$qi]['a'] ?? ''), true, 700);
                    if ($fq !== '' || $editLang !== 'fr') {
                        $toSave["cat.faq.$qi.q"] = $fq;
                    }
                    if ($fa !== '' || $editLang !== 'fr') {
                        $toSave["cat.faq.$qi.a"] = $fa;
                    }
                    if ($editLang === 'fr') {
                        if ($fq !== '') {
                            $catUpdated['faq'][$qi][0] = $fq;
                        }
                        if ($fa !== '') {
                            $catUpdated['faq'][$qi][1] = $fa;
                        }
                    }
                }

                \App\Cms\CmsStore::save('catalog.json', $catUpdated);
                \App\I18n\SiteTexts::save($editLang, $toSave);
                flash('Prix HT et textes du catalogue enregistrés en base de données ('.strtoupper($editLang).').');
                return $this->redirect('/admin/texts.php?section=catalog&lang='.urlencode($editLang));
            }

            if ($section === 'svc_details') {
                $inSvcd = is_array($_POST['svcd'] ?? null) ? $_POST['svcd'] : [];
                foreach ($svcRaw as $c => $sc) {
                    $src = is_array($inSvcd[$c] ?? null) ? $inSvcd[$c] : [];
                    foreach (['title' => 120, 'desc' => 300, 'h1' => 160, 'h2' => 200, 'imgAlt' => 180] as $f => $mx) {
                        if (array_key_exists($f, $src)) {
                            $toSave["svcd.$c.$f"] = \App\I18n\SiteTexts::cleanPlainText((string) $src[$f], false, $mx);
                        }
                    }
                    foreach (($sc['intro'] ?? []) as $i => $_) {
                        if (isset($src['intro'][$i])) {
                            $toSave["svcd.$c.intro.$i"] = \App\I18n\SiteTexts::cleanPlainText((string) $src['intro'][$i], true, 1200);
                        }
                    }
                    foreach (($sc['who'] ?? []) as $i => $_) {
                        if (isset($src['who'][$i])) {
                            $toSave["svcd.$c.who.$i"] = \App\I18n\SiteTexts::cleanPlainText((string) $src['who'][$i], false, 350);
                        }
                    }
                    foreach (($sc['inc'] ?? []) as $i => $_) {
                        if (isset($src['inc'][$i]['t'])) {
                            $toSave["svcd.$c.inc.$i.t"] = \App\I18n\SiteTexts::cleanPlainText((string) $src['inc'][$i]['t'], false, 140);
                        }
                        if (isset($src['inc'][$i]['d'])) {
                            $toSave["svcd.$c.inc.$i.d"] = \App\I18n\SiteTexts::cleanPlainText((string) $src['inc'][$i]['d'], true, 500);
                        }
                    }
                    foreach (($sc['how'] ?? []) as $i => $_) {
                        if (isset($src['how'][$i]['t'])) {
                            $toSave["svcd.$c.how.$i.t"] = \App\I18n\SiteTexts::cleanPlainText((string) $src['how'][$i]['t'], false, 140);
                        }
                        if (isset($src['how'][$i]['d'])) {
                            $toSave["svcd.$c.how.$i.d"] = \App\I18n\SiteTexts::cleanPlainText((string) $src['how'][$i]['d'], true, 500);
                        }
                    }
                    foreach (($sc['faq'] ?? []) as $i => $_) {
                        if (isset($src['faq'][$i]['q'])) {
                            $toSave["svcd.$c.faq.$i.q"] = \App\I18n\SiteTexts::cleanPlainText((string) $src['faq'][$i]['q'], false, 240);
                        }
                        if (isset($src['faq'][$i]['a'])) {
                            $toSave["svcd.$c.faq.$i.a"] = \App\I18n\SiteTexts::cleanPlainText((string) $src['faq'][$i]['a'], true, 900);
                        }
                    }
                }
                \App\I18n\SiteTexts::save($editLang, $toSave);
                flash('Fiches détaillées des 8 services enregistrées en base de données ('.strtoupper($editLang).').');
                return $this->redirect('/admin/texts.php?section=svc_details&lang='.urlencode($editLang));
            }

            if (isset($regSections[$section]['groups'])) {
                $inTxt = is_array($_POST['txt'] ?? null) ? $_POST['txt'] : [];
                foreach ($regSections[$section]['groups'] as $grpFields) {
                    if (!is_array($grpFields)) {
                        continue;
                    }
                    foreach ($grpFields as $fk => $fmeta) {
                        if (!array_key_exists($fk, $inTxt)) {
                            continue;
                        }
                        $multi = in_array($fmeta['type'] ?? 'line', ['area', 'textarea'], true);
                        $maxLen = max(20, (int) ($fmeta['max'] ?? ($multi ? 2500 : 500)));
                        $clean = \App\I18n\SiteTexts::cleanPlainText((string) $inTxt[$fk], $multi, $maxLen);
                        if ($editLang === 'fr' && $clean === '' && !empty($fmeta['fr'])) {
                            $clean = (string) $fmeta['fr'];
                        }
                        $toSave[$fk] = $clean;
                    }
                }
                \App\I18n\SiteTexts::save($editLang, $toSave);
                flash('Textes de la section « '.$allTabs[$section].' » enregistrés en base de données ('.strtoupper($editLang).').');
                return $this->redirect('/admin/texts.php?section='.urlencode($section).'&lang='.urlencode($editLang));
            }
        }

        return get_defined_vars();
    }
}
