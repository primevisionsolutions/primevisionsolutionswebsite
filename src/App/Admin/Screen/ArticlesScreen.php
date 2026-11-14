<?php

declare(strict_types=1);

namespace App\Admin\Screen;

use App\Admin\AdminScreen;
use App\Http\Request;
use App\Http\Response;
use App\Infrastructure\Security\Security;

/**
 * Administration — Articles du blog (/admin/articles.php).
 * Traitement de l'écran ; l'affichage est dans resources/views/admin/articles.php.
 */
final class ArticlesScreen extends AdminScreen
{
    protected const ACCESS = self::ACCESS_LOGIN;
    protected const VIEW = 'admin/articles';

    /** @return Response|array<string, mixed> */
    protected function process(Request $request): Response|array
    {
        ['slugs' => $slugs, 'tarifs' => $tarifs] = $this->site;
        $all = \App\Content\Blog::all();
        $today = date('Y-m-d');
        $ph = ROOT.'/assets/img/photos';
        $errs = [];
        $meAdmin = current_admin();

        $activeLangs = \App\I18n\Languages::active();
        $multiOn     = count($activeLangs) > 1;
        $editLang    = strtolower(trim((string) ($_GET['lang'] ?? $_POST['lang'] ?? 'fr')));
        if (!isset($activeLangs[$editLang])) {
            $editLang = 'fr';
        }





        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrf_ok()) {
                flash('Session expirée : réessayez.', 'err');
                return $this->redirect('/admin/articles.php');
            }
            $op = p('op');
            $s = p('slug');

            if ($op === 'delete' && ok_slug($s) && ($all[$s]['_src'] ?? '') === 'admin') {
                \App\Cms\CmsStore::delete("articles/$s.json");
                \App\Cms\CmsStore::delete("revisions/articles/$s.json");
                \App\I18n\ContentTranslations::deleteAll('article', $s);
                foreach (glob("$ph/blog-$s.*") ?: [] as $o) {
                    @unlink($o);
                }
                self::setHidden($s, true); // si un article du code porte la même adresse, il ne réapparaît pas
                flash('Article supprimé.');
                return $this->redirect('/admin/articles.php');
            }

            if ($op === 'delete_tr' && ok_slug($s) && isset($all[$s]) && $editLang !== 'fr') {
                \App\I18n\ContentTranslations::deleteAll('article', $s, $editLang);
                $hasBuiltin = \App\I18n\ContentTranslations::builtinArticleTranslation($s, $editLang) !== null;
                flash($hasBuiltin
                  ? 'Surcharge '.($activeLangs[$editLang]['label'] ?? strtoupper($editLang)).' supprimée (l’article revient à sa traduction intégrée).'
                  : 'Traduction '.($activeLangs[$editLang]['label'] ?? strtoupper($editLang)).' supprimée (l’article s’affichera en français pour cette langue).');
                return $this->redirect('/admin/articles.php?a='.urlencode($s).'&lang='.urlencode($editLang));
            }

            if ($op === 'save_tr' && ok_slug($s) && isset($all[$s]) && $editLang !== 'fr') {
                $trH1    = \App\I18n\SiteTexts::cleanPlainText(p('h1'), false, 140);
                $trTitle = \App\I18n\SiteTexts::cleanPlainText(p('title'), false, 120);
                $trDesc  = \App\I18n\SiteTexts::cleanPlainText(p('desc'), true, 200);
                $trCat   = \App\I18n\SiteTexts::cleanPlainText(p('cat'), false, 60) ?: (string) ($all[$s]['cat'] ?? 'Blog');
                $trAlt   = \App\I18n\SiteTexts::cleanPlainText(p('imgAlt'), false, 180);
                $trKw    = array_values(array_filter(array_map(static fn($w) => \App\I18n\SiteTexts::cleanPlainText($w, false, 50), explode(',', p('keywords')))));
                $trBody  = clean_html((string) ($_POST['body'] ?? ''));

                $trPayload = [
                    'h1'       => $trH1,
                    'title'    => $trTitle !== '' ? $trTitle : mb_substr($trH1, 0, 60).' | Prime Vision',
                    'short'    => $trH1,
                    'desc'     => $trDesc,
                    'cat'      => $trCat,
                    'keywords' => $trKw,
                    'imgAlt'   => $trAlt,
                    'body'     => $trBody,
                ];

                if ($trH1 === '') {
                    $errs[] = 'Le titre traduit (H1) est obligatoire.';
                }
                if ($trDesc === '' || mb_strlen($trDesc) > 200) {
                    $errs[] = 'Le résumé traduit est obligatoire (200 caractères maximum).';
                }
                if ($trBody === '') {
                    $errs[] = 'Le contenu traduit de l’article est vide.';
                }

                if (!$errs) {
                    if (\App\I18n\ContentTranslations::save('article', $s, $editLang, $trPayload)) {
                        flash('Traduction « '.($activeLangs[$editLang]['label'] ?? strtoupper($editLang)).' » enregistrée en base de données.');
                        return $this->redirect('/admin/articles.php?a='.urlencode($s).'&lang='.urlencode($editLang));
                    }
                    $errs[] = 'Impossible d’enregistrer la traduction en base de données.';
                }
                $trForm = $trPayload;
            }

            if ($op === 'save_links' && ok_slug($s) && isset($all[$s])) {
                $selSvcs = is_array($_POST['linked_services'] ?? null) ? array_map('strval', $_POST['linked_services']) : [];
                $selRels = is_array($_POST['related_articles'] ?? null) ? array_map('strval', $_POST['related_articles']) : [];
                $okLinks = \App\Seo\InternalLinks::syncArticleLinks($s, $selSvcs, $selRels);
                $okAuth  = \App\Content\Authors::saveArticleAuthorMeta($s, p('author'), p('reviewed_by'));
                if ($okLinks && $okAuth) {
                    flash('Maillage interne et signature de l’article enregistrés.');
                    return $this->redirect('/admin/articles.php?a='.urlencode($s));
                }
                $errs[] = 'Impossible d’enregistrer le maillage interne ou la signature.';
            }

            if ($op === 'toggle' && ok_slug($s) && ($all[$s]['_src'] ?? '') === 'code') {
                self::setHidden($s, empty($all[$s]['draft']));
                flash(empty($all[$s]['draft']) ? 'Article masqué du site.' : 'Article de nouveau visible.');
                return $this->redirect('/admin/articles.php');
            }

            if ($op === 'convert' && ok_slug($s) && ($all[$s]['_src'] ?? '') === 'code') {
                $a = $all[$s];
                $n = [
                    'slug'     => $s,
                    'title'    => $a['title'],
                    'h1'       => $a['h1'] ?? $a['title'],
                    'short'    => $a['short'] ?? '',
                    'desc'     => $a['desc'] ?? '',
                    'date'     => $a['date'],
                    'updated'  => $a['updated'] ?? $a['date'],
                    'cat'      => $a['cat'] ?? 'Blog',
                    'keywords' => $a['keywords'] ?? [],
                    'img'      => $a['img'] ?? '',
                    'imgAlt'   => $a['imgAlt'] ?? '',
                    'draft'    => !empty($a['draft']),
                    'body'     => clean_html(\App\Content\Blog::html($a, $tarifs, $slugs)),
                ];
                if (\App\Cms\CmsStore::save("articles/$s.json", $n)) {
                    \App\Content\Blog::revisionPush($s, $n, 'Conversion depuis le code', $meAdmin);
                    flash('Article converti : vous pouvez maintenant le modifier librement.');
                    return $this->redirect('/admin/articles.php?a='.$s);
                }
                flash('Impossible de convertir cet article.', 'err');
                return $this->redirect('/admin/articles.php?a='.$s);
            }

            if ($op === 'restore' && ok_slug($s) && ($all[$s]['_src'] ?? '') === 'admin') {
                $revId = p('rev_id');
                $rev   = \App\Content\Blog::revisionFind($s, $revId);
                if (!$rev) {
                    flash('Version introuvable dans l’historique.', 'err');
                    return $this->redirect('/admin/articles.php?a='.$s);
                }
                $currentArt = $all[$s];
                \App\Content\Blog::revisionPush($s, $currentArt, 'Avant restauration', $meAdmin);

                $snap = $rev['snapshot'];
                $imgName = (string) ($snap['img'] ?? '');
                if ($imgName !== '' && self::artCoverUrl($imgName) === '') {
                    $imgName = (string) ($currentArt['img'] ?? '');
                }
                $restored = [
                    'slug'     => $s,
                    'title'    => (string) ($snap['title'] ?? ''),
                    'h1'       => (string) ($snap['h1'] ?? ''),
                    'short'    => (string) ($snap['short'] ?? ($snap['h1'] ?? '')),
                    'desc'     => (string) ($snap['desc'] ?? ''),
                    'cat'      => (string) ($snap['cat'] ?? 'Blog'),
                    'date'     => (string) ($snap['date'] ?? $today),
                    'updated'  => max($today, (string) ($snap['date'] ?? $today)),
                    'keywords' => is_array($snap['keywords'] ?? null) ? array_values($snap['keywords']) : [],
                    'img'      => $imgName,
                    'imgAlt'   => (string) ($snap['imgAlt'] ?? ''),
                    'draft'    => !empty($snap['draft']),
                    'body'     => clean_html((string) ($snap['body'] ?? '')),
                ];
                if (\App\Cms\CmsStore::save("articles/$s.json", $restored)) {
                    $revDate = date('d/m/Y à H:i', (int) strtotime((string) ($rev['saved_at'] ?? 'now')));
                    \App\Content\Blog::revisionPush($s, $restored, 'Restauration ('.$revDate.')', $meAdmin);
                    flash('Version du '.$revDate.' restaurée avec succès.');
                    return $this->redirect('/admin/articles.php?a='.$s);
                }
                flash('Impossible d’enregistrer la version restaurée.', 'err');
                return $this->redirect('/admin/articles.php?a='.$s);
            }

            if ($op === 'save') {
                $new  = p('is_new') === '1';
                $old  = (!$new && ($all[$s]['_src'] ?? '') === 'admin') ? $all[$s] : [];
                $h1   = p('h1');
                if ($new && $s === '') {
                    $s = \App\Content\Blog::slug($h1);
                }
                $body = clean_html((string) ($_POST['body'] ?? ''));

                $authorSlug     = \App\Content\Authors::cleanSlug(p('author'));
                $reviewedBySlug = \App\Content\Authors::cleanSlug(p('reviewed_by'));
                if ($reviewedBySlug !== '' && $reviewedBySlug === $authorSlug) {
                    $reviewedBySlug = '';
                }

                $a = [
                    'slug'        => $s,
                    'title'       => p('title') ?: mb_substr($h1, 0, 60).' | Prime Vision',
                    'h1'          => $h1,
                    'short'       => p('short') ?: $h1,
                    'desc'        => p('desc'),
                    'cat'         => p('cat') ?: 'Blog',
                    'date'        => p('date'),
                    'keywords'    => array_values(array_filter(array_map('trim', explode(',', p('keywords'))))),
                    'img'         => $old['img'] ?? '',
                    'imgAlt'      => p('imgAlt'),
                    'author'      => $authorSlug,
                    'reviewed_by' => $reviewedBySlug,
                    'draft'       => p('status') === 'draft',
                    'body'        => $body,
                    '_new'        => $new,
                ];

                if ($h1 === '') {
                    $errs[] = 'Le titre de l’article est obligatoire.';
                }
                if ($a['desc'] === '' || mb_strlen($a['desc']) > 200) {
                    $errs[] = 'Le résumé est obligatoire (200 caractères maximum).';
                }
                if (mb_strlen($a['title']) > 120) {
                    $errs[] = 'Le titre pour Google est trop long (120 caractères maximum).';
                }
                if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $a['date'], $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
                    $errs[] = 'La date de publication est invalide.';
                }
                if (!ok_slug($s)) {
                    $errs[] = 'Adresse invalide : lettres minuscules, chiffres et tirets uniquement.';
                } elseif ($new && isset($all[$s])) {
                    $errs[] = 'Un article utilise déjà cette adresse.';
                }
                if ($body === '') {
                    $errs[] = 'Le contenu est vide.';
                }

                $up = $_FILES['img'] ?? null;
                if (!$errs && $up && $up['error'] === UPLOAD_ERR_OK) {
                    $ext = Security::validateUploadedImage((string) $up['tmp_name'], (int) $up['size'], 3 * 1024 * 1024);
                    if (!$ext) {
                        $errs[] = 'Image refusée : JPG, PNG ou WebP valide (3 Mo et 8000×8000 px maximum).';
                    } else {
                        foreach (glob("$ph/blog-$s.*") ?: [] as $o) {
                            @unlink($o);
                        }
                        if (move_uploaded_file($up['tmp_name'], "$ph/blog-$s.$ext")) {
                            $a['img'] = "blog-$s";
                        } else {
                            $errs[] = 'Impossible d’enregistrer l’image (droits du dossier assets/img/photos).';
                        }
                    }
                } elseif (!$errs && !empty($_POST['rmimg'])) {
                    foreach (glob("$ph/blog-$s.*") ?: [] as $o) {
                        @unlink($o);
                    }
                    $a['img'] = '';
                }

                if (!$errs) {
                    if (!$new && $old && !\App\Content\Blog::revisions($s)) {
                        \App\Content\Blog::revisionPush($s, $old, 'Version initiale archivée', $meAdmin);
                    }
                    $a['updated'] = $new ? $a['date'] : max($today, $a['date']);
                    unset($a['_new']);
                    if (\App\Cms\CmsStore::save("articles/$s.json", $a)) {
                        if (!empty($_POST['_has_links_ui'])) {
                            $selSvcs = is_array($_POST['linked_services'] ?? null) ? array_map('strval', $_POST['linked_services']) : [];
                            $selRels = is_array($_POST['related_articles'] ?? null) ? array_map('strval', $_POST['related_articles']) : [];
                            \App\Seo\InternalLinks::syncArticleLinks($s, $selSvcs, $selRels);
                            \App\Content\Authors::saveArticleAuthorMeta($s, $authorSlug, $reviewedBySlug);
                        }
                        \App\Content\Blog::revisionPush($s, $a, $new ? 'Création de l’article' : 'Modification', $meAdmin);
                        flash('Article enregistré.');
                        return $this->redirect('/admin/articles.php?a='.$s);
                    }
                    $errs[] = 'Écriture impossible : vérifiez la base de données ou les droits du dossier storage/data/.';
                }
                $form = $a;
            }
        }

        $slug = (string) ($_GET['a'] ?? '');
        $cur = null;
        if (isset($form)) {
            $cur = $form;
        } elseif (isset($_GET['new'])) {
            $cur = ['slug' => '', 'title' => '', 'h1' => '', 'short' => '', 'desc' => '', 'cat' => 'Blog', 'date' => $today, 'keywords' => [], 'img' => '', 'imgAlt' => '', 'draft' => true, 'body' => '', '_new' => true];
            $editLang = 'fr';
        } elseif ($slug !== '' && isset($all[$slug])) {
            $cur = $all[$slug];
        }

        // Cas 1b : Traduction d'un article existant dans une langue secondaire active ($editLang !== 'fr')

        return get_defined_vars();
    }

    public static function artStatus(array $a, string $today): string
    {
        return !empty($a['draft']) ? ($a['_src'] === 'code' ? 'Masqué' : 'Brouillon') : ($a['date'] > $today ? 'Programmé' : 'Publié');
    }

    public static function setHidden(string $s, bool $hide): void
    {
        $h = \App\Cms\CmsStore::json('hidden.json');
        if (!is_array($h)) {
            $h = [];
        }
        $h = array_values(array_diff($h, [$s]));
        if ($hide) {
            $h[] = $s;
        }
        \App\Cms\CmsStore::save('hidden.json', $h);

        $ps = \App\Cms\CmsStore::json('published_seeds.json');
        if (!is_array($ps)) {
            $ps = [];
        }
        $ps = array_values(array_diff($ps, [$s]));
        if (!$hide) {
            $ps[] = $s;
        }
        \App\Cms\CmsStore::save('published_seeds.json', $ps);
    }

    public static function artCoverUrl(string $imgKey): string
    {
        if ($imgKey === '') {
            return '';
        }
        foreach (['webp', 'jpg', 'png'] as $ext) {
            if (is_file(PUBLIC_PATH.'/assets/img/photos/'.$imgKey.'.'.$ext)) {
                return '/assets/img/photos/'.$imgKey.'.'.$ext;
            }
        }
        return '';
    }
}
