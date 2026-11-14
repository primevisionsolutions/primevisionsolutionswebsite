<?php

declare(strict_types=1);

namespace App\Admin\Screen;

use App\Admin\AdminScreen;
use App\Http\Request;
use App\Http\Response;

/**
 * Administration — Pages libres (/admin/pages.php).
 * Traitement de l'écran ; l'affichage est dans resources/views/admin/pages.php.
 */
final class PagesScreen extends AdminScreen
{
    protected const ACCESS = self::ACCESS_LOGIN;
    protected const VIEW = 'admin/pages';

    /** @return Response|array<string, mixed> */
    protected function process(Request $request): Response|array
    {
        $all = \App\Cms\CmsStore::pages(true);
        $today = date('Y-m-d');
        $errs = [];

        $activeLangs = \App\I18n\Languages::active();
        $multiOn     = count($activeLangs) > 1;
        $editLang    = strtolower(trim((string) ($_GET['lang'] ?? $_POST['lang'] ?? 'fr')));
        if (!isset($activeLangs[$editLang])) {
            $editLang = 'fr';
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrf_ok()) {
                flash('Session expirée : réessayez.', 'err');
                return $this->redirect('/admin/pages.php');
            }
            $op = p('op');
            $s = p('slug');
            if ($op === 'delete' && ok_slug($s) && isset($all[$s])) {
                \App\Cms\CmsStore::delete("pages/$s.json");
                \App\I18n\ContentTranslations::deleteAll('page', $s);
                flash('Page supprimée.');
                return $this->redirect('/admin/pages.php');
            }
            if ($op === 'delete_tr' && ok_slug($s) && isset($all[$s]) && $editLang !== 'fr') {
                \App\I18n\ContentTranslations::deleteAll('page', $s, $editLang);
                flash('Traduction '.($activeLangs[$editLang]['label'] ?? strtoupper($editLang)).' supprimée.');
                return $this->redirect('/admin/pages.php?a='.urlencode($s).'&lang='.urlencode($editLang));
            }
            if ($op === 'save_tr' && ok_slug($s) && isset($all[$s]) && $editLang !== 'fr') {
                $trH1    = \App\I18n\SiteTexts::cleanPlainText(p('h1'), false, 140);
                $trTitle = \App\I18n\SiteTexts::cleanPlainText(p('title'), false, 120);
                $trDesc  = \App\I18n\SiteTexts::cleanPlainText(p('desc'), true, 200);
                $trNav   = \App\I18n\SiteTexts::cleanPlainText(p('nav'), false, 30);
                $trBody  = clean_html((string) ($_POST['body'] ?? ''));
                $trPayload = [
                    'h1'    => $trH1,
                    'title' => $trTitle !== '' ? $trTitle : mb_substr($trH1, 0, 60).' | Prime Vision',
                    'desc'  => $trDesc,
                    'nav'   => $trNav,
                    'body'  => $trBody,
                ];
                if ($trH1 === '') {
                    $errs[] = 'Le titre traduit de la page est obligatoire.';
                }
                if ($trBody === '') {
                    $errs[] = 'Le contenu traduit est vide.';
                }
                if (!$errs) {
                    if (\App\I18n\ContentTranslations::save('page', $s, $editLang, $trPayload)) {
                        flash('Traduction « '.($activeLangs[$editLang]['label'] ?? strtoupper($editLang)).' » enregistrée.');
                        return $this->redirect('/admin/pages.php?a='.urlencode($s).'&lang='.urlencode($editLang));
                    }
                    $errs[] = 'Impossible d’enregistrer la traduction en base de données.';
                }
                $trForm = $trPayload;
            }
            if ($op === 'save') {
                $new = p('is_new') === '1';
                $h1 = p('h1');
                if ($new && $s === '') {
                    $s = \App\Content\Blog::slug($h1);
                }
                $body = clean_html((string) ($_POST['body'] ?? ''));
                $a = ['slug' => $s, 'title' => p('title') ?: mb_substr($h1, 0, 60).' | Prime Vision', 'h1' => $h1, 'desc' => p('desc'), 'menu' => !empty($_POST['menu']), 'nav' => p('nav'),
                    'status' => p('status') === 'draft' ? 'draft' : 'published', 'body' => $body, 'updated' => $today, '_new' => $new];
                if ($h1 === '') {
                    $errs[] = 'Le titre de la page est obligatoire.';
                }
                if (mb_strlen($a['desc']) > 200) {
                    $errs[] = 'La description est trop longue (200 caractères maximum).';
                }
                if (!ok_slug($s)) {
                    $errs[] = 'Adresse invalide : lettres minuscules, chiffres et tirets uniquement.';
                } elseif ($new && (isset($all[$s]) || reserved($s))) {
                    $errs[] = 'Cette adresse est déjà utilisée par le site : choisissez-en une autre.';
                }
                if ($body === '') {
                    $errs[] = 'Le contenu est vide.';
                }
                if (!$errs) {
                    unset($a['_new']);
                    if (isset($all[$s]) && is_array($all[$s])) {
                        foreach (['faq', 'schema_service', 'primary_keyword'] as $keepKey) {
                            if (isset($all[$s][$keepKey]) && !isset($a[$keepKey])) {
                                $a[$keepKey] = $all[$s][$keepKey];
                            }
                        }
                    }
                    if (\App\Cms\CmsStore::save("pages/$s.json", $a)) {
                        if (!empty($_POST['_has_links_ui'])) {
                            $selSvcs = is_array($_POST['linked_services'] ?? null) ? array_map('strval', $_POST['linked_services']) : [];
                            $selArts = is_array($_POST['linked_articles'] ?? null) ? array_map('strval', $_POST['linked_articles']) : [];
                            $curPgCfg = \App\Seo\InternalLinks::live()['page_links'][$s]['examples'] ?? [];
                            \App\Seo\InternalLinks::syncPageLinks($s, $selSvcs, $selArts, $curPgCfg);
                        }
                        flash('Page enregistrée.');
                        return $this->redirect('/admin/pages.php?a='.$s);
                    }
                    $errs[] = 'Écriture impossible dans le dossier data/ : vérifiez ses droits.';
                }
                $form = $a;
            }
        }

        $slug = (string) ($_GET['a'] ?? '');
        $cur = null;
        if (isset($form)) {
            $cur = $form;
        } elseif (isset($_GET['new'])) {
            $cur = ['slug' => '', 'title' => '', 'h1' => '', 'desc' => '', 'menu' => false, 'nav' => '', 'status' => 'published', 'body' => '', '_new' => true];
            $editLang = 'fr';
        } elseif ($slug !== '' && isset($all[$slug])) {
            $cur = $all[$slug];
        }

        return get_defined_vars();
    }
}
