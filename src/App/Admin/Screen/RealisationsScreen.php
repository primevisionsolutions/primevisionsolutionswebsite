<?php

declare(strict_types=1);

namespace App\Admin\Screen;

use App\Admin\AdminScreen;
use App\Http\Request;
use App\Http\Response;
use App\Infrastructure\Security\Security;

/**
 * Administration — Réalisations (/admin/realisations.php).
 * Traitement de l'écran ; l'affichage est dans resources/views/admin/realisations.php.
 */
final class RealisationsScreen extends AdminScreen
{
    protected const ACCESS = self::ACCESS_LOGIN;
    protected const VIEW = 'admin/realisations';

    /** @return Response|array<string, mixed> */
    protected function process(Request $request): Response|array
    {
        ['services' => $services] = $this->site;
        // Administration des réalisations : liste, ajout, modification, suppression.
        $all = \App\Content\Portfolio::all();
        $today = date('Y-m-d');
        $dir = PUBLIC_PATH.'/assets/img/realisations';
        $errs = [];
        \defined('RZ_MAX_IMG') || \define('RZ_MAX_IMG', 12);

        // Image valide : JPG, PNG ou WebP, 4 Mo maximum, dimensions et MIME réel vérifiés.

        // Enregistre l'image sous un nom aléatoire : r-<slug>-<8 hexa>.<ext>, puis génère .webp et -og.jpg



        // Fichier envoyé (un seul champ) : null si aucun fichier choisi.


        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrf_ok()) {
                flash('Session expirée : réessayez.', 'err');
                return $this->redirect('/admin/realisations.php');
            }
            $op = p('op');
            $s = p('slug');

            // ---- Réglages globaux de la page /realisations et de l'encadré Prototype
            if ($op === 'proto_settings') {
                $pLang = strtolower(trim((string) ($_POST['plang'] ?? 'fr')));
                if (!in_array($pLang, ['fr', 'en', 'it'], true)) {
                    $pLang = 'fr';
                }
                $okToggle = \App\Cms\TrustSettings::save([
                    'show_prototype_notice' => !empty($_POST['show_prototype_notice']),
                ]);
                $okTexts = \App\I18n\SiteTexts::save($pLang, [
                    'rzp.h1'           => \App\I18n\SiteTexts::cleanPlainText((string) ($_POST['rzp_h1'] ?? ''), false, 160),
                    'rzp.lead'         => \App\I18n\SiteTexts::cleanPlainText((string) ($_POST['rzp_lead'] ?? ''), true, 280),
                    'rzd.proto_notice' => \App\I18n\SiteTexts::cleanPlainText((string) ($_POST['rzd_proto_notice'] ?? ''), true, 360),
                ]);
                if ($okToggle && $okTexts) {
                    flash('Réglages Prototype et textes ('.strtoupper($pLang).') enregistrés.');
                    return $this->redirect('/admin/realisations.php?plang='.urlencode($pLang));
                }
                $errs[] = 'Impossible d’enregistrer les réglages Prototype.';
            }

            // ---- Suppression (fiche + toutes ses images)
            if ($op === 'delete' && ok_slug($s) && isset($all[$s])) {
                foreach (array_merge([$all[$s]['cover'], $all[$s]['logo'] ?? ''], (array) $all[$s]['gallery']) as $f) {
                    self::rzRm((string) $f, $dir);
                }
                \App\Cms\CmsStore::delete("realisations/$s.json");
                flash('Réalisation supprimée.');
                return $this->redirect('/admin/realisations.php');
            }

            // ---- Enregistrement
            if ($op === 'save') {
                $eLang = strtolower(trim((string) ($_POST['lang'] ?? 'fr')));
                if (!in_array($eLang, ['fr', 'en', 'it'], true)) {
                    $eLang = 'fr';
                }
                $new = p('is_new') === '1';
                $h1 = p('h1');
                if ($new && $s === '') {
                    $s = \App\Content\Blog::slug($h1);
                }
                $old = (!$new && isset($all[$s])) ? $all[$s] : [];
                $projType = p('project_type') === 'prototype' ? 'prototype' : 'client';

                if ($eLang !== 'fr' && !$new && isset($all[$s])) {
                    $oldTr = \App\I18n\ContentTranslations::find('realisation', $s, $eLang) ?? [];
                    $trPayload = $oldTr + [
                        'title'            => '',
                        'sector'           => '',
                        'duration'         => '',
                        'summary'          => '',
                        'body'             => '',
                        'results'          => [],
                        'meta_title'       => '',
                        'meta_description' => '',
                        'img_alts'         => [],
                    ];
                    $trPayload['title']            = $h1;
                    $trPayload['sector']           = p('sector');
                    $trPayload['duration']         = p('duration');
                    $trPayload['summary']          = p('summary');
                    $trPayload['results']          = self::rzLines((string) ($_POST['results'] ?? ''));
                    $trPayload['body']             = clean_html((string) ($_POST['body'] ?? ''));
                    $trPayload['meta_title']       = \App\I18n\SiteTexts::cleanPlainText((string) ($_POST['meta_title'] ?? ''), false, 100);
                    $trPayload['meta_description'] = \App\I18n\SiteTexts::cleanPlainText((string) ($_POST['meta_description'] ?? ''), true, 220);
                    $postedAlts = is_array($_POST['alt_img'] ?? null) ? $_POST['alt_img'] : [];
                    $cleanAlts = is_array($oldTr['img_alts'] ?? null) ? $oldTr['img_alts'] : [];
                    foreach ($postedAlts as $af => $av) {
                        if (!is_string($af) || (!\App\Content\Portfolio::imgOk($af) && !preg_match('/^#\d{1,2}$/', $af))) {
                            continue;
                        }
                        $cv = \App\I18n\SiteTexts::cleanPlainText((string) $av, false, 180);
                        if ($cv === '') {
                            unset($cleanAlts[$af]);
                        } else {
                            $cleanAlts[$af] = $cv;
                        }
                    }
                    $trPayload['img_alts'] = $cleanAlts;
                    if ($h1 !== '' && (mb_strlen($h1) > 120 || preg_match('/[<>]/', $h1))) {
                        $errs[] = 'Le titre traduit ne doit pas dépasser 120 caractères (sans < ni >).';
                    }
                    if (mb_strlen($trPayload['summary']) > 220 || preg_match('/[<>]/', $trPayload['summary'])) {
                        $errs[] = 'Le résumé traduit : 220 caractères maximum, sans < ni >.';
                    }
                    foreach (['sector' => 60, 'duration' => 40] as $k => $max) {
                        if (mb_strlen($trPayload[$k]) > $max || preg_match('/[<>]/', $trPayload[$k])) {
                            $errs[] = "Champ « $k » trop long ou invalide.";
                        }
                    }
                    foreach ($trPayload['results'] as $x) {
                        if (mb_strlen($x) > 160 || preg_match('/[<>]/', $x)) {
                            $errs[] = 'Chaque résultat : 160 caractères maximum, sans < ni >.';
                            break;
                        }
                    }
                    if (!$errs) {
                        $baseRec = $all[$s];
                        $baseRec['type']       = $projType;
                        $baseRec['updated_at'] = $today;
                        \App\Cms\CmsStore::save("realisations/$s.json", $baseRec);
                        if (\App\I18n\ContentTranslations::save('realisation', $s, $eLang, $trPayload)) {
                            flash('Traduction ('.strtoupper($eLang).') enregistrée.');
                            return $this->redirect('/admin/realisations.php?a='.urlencode($s).'&lang='.urlencode($eLang));
                        }
                        $errs[] = 'Écriture impossible de la traduction.';
                    }
                    $form = array_merge($all[$s], $trPayload, ['type' => $projType, '_new' => false, '_lang' => $eLang]);
                } else {
                    $metaTitleIn = \App\I18n\SiteTexts::cleanPlainText((string) ($_POST['meta_title'] ?? ''), false, 100);
                    $metaDescIn  = \App\I18n\SiteTexts::cleanPlainText((string) ($_POST['meta_description'] ?? ''), true, 220);
                    $postedAlts  = is_array($_POST['alt_img'] ?? null) ? $_POST['alt_img'] : [];
                    $cleanAlts   = is_array($old['img_alts'] ?? null) ? $old['img_alts'] : [];
                    foreach ($postedAlts as $af => $av) {
                        if (!is_string($af) || (!\App\Content\Portfolio::imgOk($af) && !preg_match('/^#\d{1,2}$/', $af))) {
                            continue;
                        }
                        $cv = \App\I18n\SiteTexts::cleanPlainText((string) $av, false, 180);
                        if ($cv === '') {
                            unset($cleanAlts[$af]);
                        } else {
                            $cleanAlts[$af] = $cv;
                        }
                    }
                    $newCoverAlt = \App\I18n\SiteTexts::cleanPlainText((string) ($_POST['alt_cover_new'] ?? ''), false, 180);
                    $r = ['slug' => $s, 'title' => $h1, 'service' => p('service'), 'type' => $projType, 'client' => p('client'), 'sector' => p('sector'), 'year' => p('year'), 'duration' => p('duration'),
                        'summary' => p('summary'), 'url' => p('url'), 'date' => p('date'), 'draft' => p('status') === 'draft',
                        'results' => self::rzLines((string) ($_POST['results'] ?? '')), 'tech' => array_values(array_filter(array_map('trim', explode(',', p('tech'))))),
                        'body' => clean_html((string) ($_POST['body'] ?? '')),
                        'meta_title' => $metaTitleIn, 'meta_description' => $metaDescIn, 'img_alts' => $cleanAlts,
                        'cover' => $old['cover'] ?? '', 'logo' => $old['logo'] ?? '', 'gallery' => array_values((array) ($old['gallery'] ?? []))];

                    // Champs obligatoires : titre, catégorie, adresse, date. Tout le reste est facultatif.
                    if ($h1 === '' || mb_strlen($h1) > 120 || preg_match('/[<>]/', $h1)) {
                        $errs[] = 'Le titre est obligatoire (120 caractères maximum, sans < ni >).';
                    }
                    if (!isset($services[$r['service']])) {
                        $errs[] = 'Choisissez la catégorie (service).';
                    }
                    if (!ok_slug($s)) {
                        $errs[] = 'Adresse invalide : lettres minuscules, chiffres et tirets uniquement.';
                    } elseif ($new && isset($all[$s])) {
                        $errs[] = 'Une réalisation utilise déjà cette adresse.';
                    }
                    if (mb_strlen($r['summary']) > 220 || preg_match('/[<>]/', $r['summary'])) {
                        $errs[] = 'Le résumé : 220 caractères maximum, sans < ni >.';
                    }
                    foreach (['client' => 60, 'sector' => 60, 'duration' => 40] as $k => $max) {
                        if (mb_strlen($r[$k]) > $max || preg_match('/[<>]/', $r[$k])) {
                            $errs[] = "Champ « $k » trop long ou invalide.";
                        }
                    }
                    if ($r['year'] !== '' && !preg_match('/^\d{4}$/', $r['year'])) {
                        $errs[] = 'L’année doit comporter 4 chiffres.';
                    }
                    if ($r['url'] !== '' && !preg_match('#^https://[^\s<>"\']+$#', $r['url'])) {
                        $errs[] = 'Le lien doit commencer par https:// (ou rester vide).';
                    }
                    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $r['date'], $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
                        $errs[] = 'La date est invalide.';
                    }
                    foreach ($r['results'] as $x) {
                        if (mb_strlen($x) > 160 || preg_match('/[<>]/', $x)) {
                            $errs[] = 'Chaque résultat : 160 caractères maximum, sans < ni >.';
                            break;
                        }
                    }

                    // Images : on valide tout avant de déplacer le moindre fichier.
                    $coverUp = self::rzFile('cover');
                    $logoUp = self::rzFile('logo');
                    $gal = [];
                    $gf = $_FILES['gallery'] ?? null;
                    if ($gf && is_array($gf['name'])) {
                        foreach (array_keys($gf['name']) as $i) {
                            if ($gf['error'][$i] !== UPLOAD_ERR_NO_FILE) {
                                $gal[] = ['tmp' => $gf['tmp_name'][$i], 'size' => $gf['size'][$i], 'err' => $gf['error'][$i]];
                            }
                        }
                    }
                    foreach (array_filter(array_merge([$coverUp, $logoUp], $gal)) as $f) {
                        if (!self::rzValid($f)) {
                            $errs[] = 'Image refusée : JPG, PNG ou WebP, 4 Mo maximum.';
                            break;
                        }
                    }
                    $rmG = array_values(array_intersect((array) ($_POST['rm_gallery'] ?? []), $r['gallery']));
                    if (count($r['gallery']) - count($rmG) + count($gal) > RZ_MAX_IMG) {
                        $errs[] = 'Maximum '.RZ_MAX_IMG.' images dans la galerie.';
                    }

                    if (!$errs) {
                        // Couverture
                        if ($coverUp) {
                            if (($n = self::rzStore($coverUp, $s, $dir)) !== null) {
                                if ($r['cover'] !== '') {
                                    unset($r['img_alts'][$r['cover']]);
                                }
                                self::rzRm($r['cover'], $dir);
                                $r['cover'] = $n;
                                if ($newCoverAlt !== '') {
                                    $r['img_alts'][$n] = $newCoverAlt;
                                }
                            } else {
                                $errs[] = 'Impossible d’enregistrer la couverture (droits du dossier assets/img/realisations).';
                            }
                        } elseif (!empty($_POST['rmcover'])) {
                            if ($r['cover'] !== '') {
                                unset($r['img_alts'][$r['cover']]);
                            }
                            self::rzRm($r['cover'], $dir);
                            $r['cover'] = '';
                        }
                        // Logo du client
                        if ($logoUp) {
                            if (($n = self::rzStore($logoUp, $s, $dir, false)) !== null) {
                                self::rzRm($r['logo'], $dir);
                                $r['logo'] = $n;
                            } else {
                                $errs[] = 'Impossible d’enregistrer le logo.';
                            }
                        } elseif (!empty($_POST['rmlogo'])) {
                            self::rzRm($r['logo'], $dir);
                            $r['logo'] = '';
                        }
                        // Galerie
                        foreach ($rmG as $f) {
                            unset($r['img_alts'][$f]);
                            self::rzRm($f, $dir);
                        }
                        $r['gallery'] = array_values(array_diff($r['gallery'], $rmG));
                        foreach ($gal as $f) {
                            if (($n = self::rzStore($f, $s, $dir)) !== null) {
                                $r['gallery'][] = $n;
                            } else {
                                $errs[] = 'Une image de la galerie n’a pas pu être enregistrée.';
                            }
                        }
                        if (!$errs) {
                            $r['updated_at'] = $new ? ($r['date'] ?: $today) : $today;
                            if (\App\Cms\CmsStore::save("realisations/$s.json", $r)) {
                                if (!empty($_POST['_has_links_ui'])) {
                                    $selSvcs = is_array($_POST['linked_services'] ?? null) ? array_map('strval', $_POST['linked_services']) : [$r['service']];
                                    \App\Seo\InternalLinks::syncRealisationLinks($s, $selSvcs);
                                }
                                flash('Réalisation enregistrée.');
                                return $this->redirect('/admin/realisations.php?a='.$s);
                            }
                            $errs[] = 'Écriture impossible : vérifiez les droits du dossier data/ ou la base.';
                        }
                    }
                    $form = $r + ['_new' => $new, '_lang' => 'fr'];
                }
            }
        }

        $slug = (string) ($_GET['a'] ?? '');
        $cur = null;
        $editLang = strtolower(trim((string) ($_GET['lang'] ?? 'fr')));
        if (!in_array($editLang, ['fr', 'en', 'it'], true)) {
            $editLang = 'fr';
        }
        if (isset($form)) {
            $cur = $form;
            $editLang = $form['_lang'] ?? $editLang;
        } elseif (isset($_GET['new'])) {
            $cur = ['slug' => '', 'title' => '', 'service' => (string) ($_GET['service'] ?? ''), 'type' => 'prototype', 'client' => '', 'sector' => '', 'year' => date('Y'), 'duration' => '', 'summary' => '', 'url' => '', 'date' => $today, 'draft' => false, 'results' => [], 'tech' => [], 'body' => '', 'meta_title' => '', 'meta_description' => '', 'img_alts' => [], 'cover' => '', 'logo' => '', 'gallery' => [], '_new' => true];
            $editLang = 'fr';
        } elseif ($slug !== '' && isset($all[$slug])) {
            $cur = $all[$slug];
            if ($editLang !== 'fr') {
                $tr = \App\I18n\ContentTranslations::find('realisation', $slug, $editLang) ?? [];
                foreach (['title','sector','duration','summary','body','meta_title','meta_description'] as $fk) {
                    if (isset($tr[$fk]) && is_string($tr[$fk]) && $tr[$fk] !== '') {
                        $cur[$fk] = $tr[$fk];
                    } elseif (in_array($fk, ['meta_title','meta_description'], true)) {
                        $cur[$fk] = (string) ($tr[$fk] ?? '');
                    }
                }
                if (!empty($tr['results']) && is_array($tr['results'])) {
                    $cur['results'] = $tr['results'];
                }
                $cur['img_alts'] = is_array($tr['img_alts'] ?? null) ? $tr['img_alts'] : [];
            }
        }

        // ---- Formulaire

        return get_defined_vars();
    }

    public static function rzValid(array $f): bool
    {
        if (($f['err'] ?? 1) !== UPLOAD_ERR_OK) {
            return false;
        }
        return Security::validateUploadedImage((string) $f['tmp'], (int) $f['size'], 4 * 1024 * 1024) !== null;
    }

    public static function rzStore(array $f, string $slug, string $dir, bool $withOg = true): ?string
    {
        $ext = Security::validateUploadedImage((string) $f['tmp'], (int) $f['size'], 4 * 1024 * 1024);
        if (!$ext) {
            return null;
        }
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $name = 'r-'.$slug.'-'.bin2hex(random_bytes(4)).'.'.$ext;
        if (!move_uploaded_file($f['tmp'], "$dir/$name")) {
            return null;
        }
        \App\Support\ImageOptimizer::optimize("$dir/$name", IMG_MAX_REALISATION, true, true, $withOg);
        return $name;
    }

    public static function rzRm(string $f, string $dir): void
    {
        if (!\App\Content\Portfolio::imgOk($f)) {
            return;
        }
        @unlink("$dir/$f");
        $webp = (string) preg_replace('/\.(?:png|jpe?g)$/i', '.webp', $f);
        if ($webp !== $f && \App\Content\Portfolio::imgOk($webp)) {
            @unlink("$dir/$webp");
        }
        $og = (string) preg_replace('/\.(?:png|jpe?g|webp)$/i', '-og.jpg', $f);
        if ($og !== $f && preg_match('/^r-[a-z0-9-]+-[a-f0-9]{8}-og\.jpg$/', $og)) {
            @unlink("$dir/$og");
        }
    }

    public static function rzLines(string $s): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/u', $s) ?: [])));
    }

    public static function rzFile(string $key): ?array
    {
        $f = $_FILES[$key] ?? null;
        if (!$f || !is_scalar($f['error']) || $f['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        return ['tmp' => $f['tmp_name'], 'size' => $f['size'], 'err' => $f['error']];
    }
}
