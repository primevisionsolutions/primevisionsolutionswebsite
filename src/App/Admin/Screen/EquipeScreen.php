<?php

declare(strict_types=1);

namespace App\Admin\Screen;

use App\Admin\AdminScreen;
use App\Http\Request;
use App\Http\Response;
use App\Infrastructure\Security\Security;

/**
 * Administration — Équipe et auteurs (/admin/equipe.php).
 * Traitement de l'écran ; l'affichage est dans resources/views/admin/equipe.php.
 */
final class EquipeScreen extends AdminScreen
{
    protected const ACCESS = self::ACCESS_LOGIN;
    protected const VIEW = 'admin/equipe';

    /** @return Response|array<string, mixed> */
    protected function process(Request $request): Response|array
    {
        $all      = \App\Content\Authors::all();
        $today    = date('Y-m-d');
        $photoDir = PUBLIC_PATH.'/assets/img/team';
        $errs     = [];



        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrf_ok()) {
                flash('Session expirée : réessayez.', 'err');
                return $this->redirect('/admin/equipe.php');
            }
            $op = p('op');

            if ($op === 'toggle_global') {
                $show = !empty($_POST['show_authors']);
                if (\App\Cms\TrustSettings::save(['show_authors' => $show])) {
                    flash($show ? 'Affichage public des auteurs et de la section « L’équipe » activé.' : 'Affichage public des auteurs désactivé (mode Organisation actif).');
                    return $this->redirect('/admin/equipe.php');
                }
                $errs[] = 'Impossible d’enregistrer l’interrupteur global.';
            }

            if ($op === 'delete') {
                $s = \App\Content\Authors::cleanSlug(p('slug'));
                if ($s !== '' && isset($all[$s])) {
                    self::tmRmPhoto((string) ($all[$s]['photo'] ?? ''), $photoDir);
                    unset($all[$s]);
                    \App\Content\Authors::saveAll($all);
                    flash('Fiche membre supprimée.');
                    return $this->redirect('/admin/equipe.php');
                }
            }

            if ($op === 'save') {
                $isNew = p('is_new') === '1';
                $name  = \App\I18n\SiteTexts::cleanPlainText(p('name'), false, 100);
                $s     = \App\Content\Authors::cleanSlug(p('slug') !== '' ? p('slug') : \App\Content\Blog::slug($name));
                $old   = (!$isNew && isset($all[$s])) ? $all[$s] : [];

                $linkedin = trim(p('linkedin'));
                if ($linkedin !== '' && !preg_match('#^https://(?:[a-z]{2,3}\.)?linkedin\.com/#i', $linkedin)) {
                    $errs[] = 'Le lien LinkedIn doit commencer par https://www.linkedin.com/…';
                }
                if ($name === '') {
                    $errs[] = 'Le nom du membre est obligatoire.';
                }
                if ($s === '') {
                    $errs[] = 'Adresse invalide : lettres minuscules, chiffres et tirets uniquement.';
                } elseif ($isNew && isset($all[$s])) {
                    $errs[] = 'Une fiche utilise déjà cette adresse.';
                }

                $metaTitle = \App\I18n\SiteTexts::cleanPlainText(p('meta_title'), false, 60);
                $photo     = (string) ($old['photo'] ?? '');

                $up = $_FILES['photo'] ?? null;
                if (!$errs && $up && is_scalar($up['error']) && (int) $up['error'] === UPLOAD_ERR_OK) {
                    $ext = Security::validateUploadedImage((string) $up['tmp_name'], (int) $up['size'], 3 * 1024 * 1024);
                    if (!$ext) {
                        $errs[] = 'Photo refusée : JPG, PNG ou WebP valide (3 Mo maximum).';
                    } else {
                        if (!is_dir($photoDir)) {
                            @mkdir($photoDir, 0755, true);
                        }
                        $newPhoto = 'tm-'.$s.'-'.bin2hex(random_bytes(4)).'.'.$ext;
                        if (move_uploaded_file((string) $up['tmp_name'], "$photoDir/$newPhoto")) {
                            if ($photo !== '') {
                                self::tmRmPhoto($photo, $photoDir);
                            }
                            \App\Support\ImageOptimizer::optimize("$photoDir/$newPhoto", 640, true, true, false);
                            $photo = $newPhoto;
                        } else {
                            $errs[] = 'Impossible d’enregistrer la photo dans public/assets/img/team/.';
                        }
                    }
                } elseif (!$errs && !empty($_POST['rmphoto']) && $photo !== '') {
                    self::tmRmPhoto($photo, $photoDir);
                    $photo = '';
                }

                $rec = [
                    'slug'         => $s,
                    'name'         => $name,
                    'role'         => \App\I18n\SiteTexts::cleanPlainText(p('role'), false, 120),
                    'role_en'      => \App\I18n\SiteTexts::cleanPlainText(p('role_en'), false, 120),
                    'role_it'      => \App\I18n\SiteTexts::cleanPlainText(p('role_it'), false, 120),
                    'bio'          => \App\I18n\SiteTexts::cleanPlainText(p('bio'), true, 800),
                    'bio_en'       => \App\I18n\SiteTexts::cleanPlainText(p('bio_en'), true, 800),
                    'bio_it'       => \App\I18n\SiteTexts::cleanPlainText(p('bio_it'), true, 800),
                    'photo'        => $photo,
                    'linkedin'     => $linkedin,
                    'expertise'    => p('expertise'),
                    'expertise_en' => p('expertise_en'),
                    'expertise_it' => p('expertise_it'),
                    'meta_title'   => $metaTitle,
                    'is_published' => p('status') === 'published',
                    'sort_order'   => (int) ($_POST['sort_order'] ?? ($old['sort_order'] ?? 100)),
                    'created_at'   => (string) ($old['created_at'] ?? $today),
                    'updated_at'   => $today,
                ];

                if (!$errs) {
                    $norm = \App\Content\Authors::normalize($rec);
                    if ($norm !== null) {
                        $all[$s] = $norm;
                        if (\App\Content\Authors::saveAll($all)) {
                            flash('Fiche auteur / membre enregistrée.');
                            return $this->redirect('/admin/equipe.php?a='.urlencode($s));
                        }
                    }
                    $errs[] = 'Impossible d’enregistrer la fiche en base.';
                }
                $form = \App\Content\Authors::normalize($rec + ['slug' => $s ?: 'temp', 'name' => $name ?: 'Membre']) ?? $rec;
                $form['slug'] = $s;
                $form['name'] = $name;
                $form['_new'] = $isNew;
            }
        }

        $slug = \App\Content\Authors::cleanSlug((string) ($_GET['a'] ?? ''));
        $cur  = null;
        if (isset($form)) {
            $cur = $form;
        } elseif (isset($_GET['new'])) {
            $cur = [
                'slug' => '', 'name' => '', 'role' => '', 'role_en' => '', 'role_it' => '',
                'bio' => '', 'bio_en' => '', 'bio_it' => '', 'photo' => '', 'linkedin' => '',
                'expertise' => [], 'expertise_en' => [], 'expertise_it' => [],
                'meta_title' => '', 'is_published' => false, 'sort_order' => 100, '_new' => true,
            ];
        } elseif ($slug !== '' && isset($all[$slug])) {
            $cur = $all[$slug];
        }

        return get_defined_vars();
    }

    public static function tmRmPhoto(string $f, string $dir): void
    {
        if (!\App\Content\Authors::photoOk($f)) {
            return;
        }
        @unlink("$dir/$f");
        $webp = (string) preg_replace('/\.(?:png|jpe?g)$/i', '.webp', $f);
        if ($webp !== $f && \App\Content\Authors::photoOk($webp)) {
            @unlink("$dir/$webp");
        }
    }
}
