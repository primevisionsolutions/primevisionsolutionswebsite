<?php

declare(strict_types=1);

namespace App\Admin\Screen;

use App\Admin\AdminScreen;
use App\Http\Request;
use App\Http\Response;
use App\Infrastructure\Security\Security;
use HttpCache;

/**
 * Administration — Logos clients (/admin/clients.php).
 * Traitement de l'écran ; l'affichage est dans resources/views/admin/clients.php.
 */
final class ClientsScreen extends AdminScreen
{
    protected const ACCESS = self::ACCESS_LOGIN;
    protected const VIEW = 'admin/clients';

    /** @return Response|array<string, mixed> */
    protected function process(Request $request): Response|array
    {
        $raw = \App\Cms\CmsStore::json('clients.json');
        $items = $raw['items'] ?? [];
        $title = ($raw['title'] ?? '') ?: 'Ils nous font confiance';
        $trust = \App\Cms\TrustSettings::all();
        $dir = ROOT.'/assets/img/clients';
        $errs = [];





        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrf_ok()) {
                flash('Session expirée : réessayez.', 'err');
                return $this->redirect('/admin/clients.php');
            }
            $op = p('op');
            $id = p('id');
            $i = preg_match('/^[a-f0-9]{8}$/', $id) ? self::clIdx($items, $id) : -1;
            if ($op === 'toggles') {
                $ok = \App\Cms\TrustSettings::save([
                    'show_clients'     => !empty($_POST['show_clients']),
                    'show_reassurance' => !empty($_POST['show_reassurance']),
                ]);
                if ($ok) {
                    flash('Réglages d’affichage de la page d’accueil enregistrés.');
                    return $this->redirect('/admin/clients.php');
                }
                $errs[] = 'Écriture impossible dans la configuration : vérifiez la base ou les droits de storage/data/.';
            } elseif ($op === 'reassurance_texts') {
                $allOk = true;
                foreach (['fr', 'en', 'it'] as $lc) {
                    $rawVal = (string) ($_POST['reassure_'.$lc] ?? '');
                    $clean  = \App\I18n\SiteTexts::cleanPlainText($rawVal, false, 360);
                    if (!\App\I18n\SiteTexts::save($lc, ['home.reassure.text' => $clean])) {
                        $allOk = false;
                    }
                }
                if ($allOk) {
                    flash('Textes du Bandeau de réassurance enregistrés (FR, EN, IT).');
                    return $this->redirect('/admin/clients.php');
                }
                $errs[] = 'Impossible d’enregistrer les textes du bandeau de réassurance.';
            } elseif ($op === 'title') {
                $t = p('title');
                if ($t === '' || mb_strlen($t) > 80 || preg_match('/[<>]/', $t)) {
                    $errs[] = 'Titre invalide (80 caractères maximum, sans < ni >).';
                } elseif (self::clSave($t, $items)) {
                    flash('Titre enregistré.');
                    return $this->redirect('/admin/clients.php');
                } else {
                    $errs[] = 'Écriture impossible dans le dossier data/ : vérifiez ses droits.';
                }
            } elseif ($op === 'optimize') {
                // Images déjà en ligne : copies WebP + miniatures OG JPEG 1200x630 (sans supprimer les PNG/JPG originaux)
                @set_time_limit(120);
                $a = \App\Support\ImageOptimizer::optimizeDirectory($dir, IMG_MAX_LOGO, true, false, false);
                $b = \App\Support\ImageOptimizer::optimizeDirectory(ROOT.'/assets/img/realisations', IMG_MAX_REALISATION, true, false, true);
                $ko = static fn(int $n): string => number_format($n / 1024, 0, ',', ' ').' Ko';
                $skip = $a['skipped'] + $b['skipped'];
                // Les pages cachées (HttpCache, 300 s) doivent être régénérées pour servir les nouvelles balises <picture>.
                if (class_exists('HttpCache')) {
                    HttpCache::purge();
                }
                flash(sprintf('%d images optimisées : %s → %s servis aux navigateurs.', $a['files'] + $b['files'], $ko($a['before'] + $b['before']), $ko($a['after'] + $b['after']))
                  .($skip ? sprintf(' %d fichier(s) ignoré(s) : droits d’écriture insuffisants sur le serveur.', $skip) : ''), $skip ? 'err' : 'ok');
                return $this->redirect('/admin/clients.php');
            } elseif ($op === 'move' && $i >= 0) {
                $j = $i + ((int) p('dir') < 0 ? -1 : 1);
                if (isset($items[$j])) {
                    [$items[$i], $items[$j]] = [$items[$j], $items[$i]];
                    self::clSave($title, $items);
                }
                return $this->redirect('/admin/clients.php');
            } elseif ($op === 'delete' && $i >= 0) {
                self::clRm($dir, $id);
                unset($items[$i]);
                self::clSave($title, $items);
                flash('Client supprimé.');
                return $this->redirect('/admin/clients.php');
            } elseif ($op === 'save') {
                $new = p('is_new') === '1';
                if (!$new && $i < 0) {
                    flash('Client introuvable.', 'err');
                    return $this->redirect('/admin/clients.php');
                }
                if ($new) {
                    $id = bin2hex(random_bytes(4));
                }
                $c = ['id' => $id, 'name' => p('name'), 'url' => p('url'), 'logo' => $new ? '' : ($items[$i]['logo'] ?? '')];
                if ($c['name'] === '' || mb_strlen($c['name']) > 60 || preg_match('/[<>]/', $c['name'])) {
                    $errs[] = 'Le nom du client est obligatoire (60 caractères maximum, sans < ni >).';
                }
                if ($c['url'] !== '' && !preg_match('#^https://[^\s<>"\']+$#', $c['url'])) {
                    $errs[] = 'Le lien doit commencer par https:// (ou rester vide).';
                }
                $up = $_FILES['logo'] ?? null;
                $has = $up && $up['error'] === UPLOAD_ERR_OK;
                if ($up && !in_array($up['error'], [UPLOAD_ERR_OK, UPLOAD_ERR_NO_FILE], true)) {
                    $errs[] = 'Échec du téléversement (fichier trop lourd ?).';
                }
                if ($new && !$has && !$errs) {
                    $errs[] = 'Ajoutez le logo du client.';
                }
                if ($has) {
                    $ext = Security::validateUploadedImage((string) $up['tmp_name'], (int) $up['size'], 2 * 1024 * 1024);
                    if (!$ext) {
                        $errs[] = 'Logo refusé : JPG, PNG ou WebP valide (2 Mo et 8000×8000 px maximum).';
                    }
                }
                if (!$errs && $has) {
                    if (!is_dir($dir)) {
                        @mkdir($dir, 0755, true);
                    }
                    self::clRm($dir, $id);
                    if (move_uploaded_file($up['tmp_name'], "$dir/c-$id.$ext")) {
                        $c['logo'] = "c-$id.$ext";
                        \App\Support\ImageOptimizer::optimize("$dir/c-$id.$ext", IMG_MAX_LOGO);
                    } else {
                        $errs[] = 'Impossible d’enregistrer le logo (droits du dossier assets/img/clients).';
                    }
                }
                if (!$errs) {
                    if ($new) {
                        $items[] = $c;
                    } else {
                        $items[$i] = $c;
                    }
                    if (self::clSave($title, $items)) {
                        flash('Client enregistré.');
                        return $this->redirect('/admin/clients.php');
                    }
                    $errs[] = 'Écriture impossible dans le dossier data/ : vérifiez ses droits.';
                }
                $form = $c + ['_new' => $new];
            }
        }

        $cur = null;
        if (isset($form)) {
            $cur = $form;
        } elseif (isset($_GET['new'])) {
            $cur = ['id' => '', 'name' => '', 'url' => '', 'logo' => '', '_new' => true];
        } elseif (preg_match('/^[a-f0-9]{8}$/', (string) ($_GET['c'] ?? '')) && ($k = self::clIdx($items, $_GET['c'])) >= 0) {
            $cur = $items[$k];
        }

        return get_defined_vars();
    }

    public static function clSave(string $title, array $items): bool
    {
        $cur = \App\Cms\CmsStore::json('clients.json');
        $enabled = array_key_exists('enabled', $cur) ? (bool) $cur['enabled'] : \App\Cms\TrustSettings::all()['show_clients'];
        return \App\Cms\CmsStore::save('clients.json', ['enabled' => $enabled, 'title' => $title, 'items' => array_values($items)]);
    }

    public static function clIdx(array $items, string $id): int
    {
        foreach ($items as $i => $c) {
            if (($c['id'] ?? '') === $id) {
                return $i;
            }
        } return -1;
    }

    public static function clRm(string $dir, string $id): void
    {
        foreach (glob("$dir/c-$id.*") ?: [] as $f) {
            @unlink($f);
        }
    }
}
