<?php

declare(strict_types=1);

namespace App\Admin\Screen;

use App\Admin\AdminScreen;
use App\Http\Request;
use App\Http\Response;

/**
 * Administration — Langues (/admin/languages.php).
 * Traitement de l'écran ; l'affichage est dans resources/views/admin/languages.php.
 */
final class LanguagesScreen extends AdminScreen
{
    protected const ACCESS = self::ACCESS_LOGIN;
    protected const VIEW = 'admin/languages';

    /** @return Response|array<string, mixed> */
    protected function process(Request $request): Response|array
    {
        $avail = pvs_available_languages();
        $configured = pvs_languages();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            pvs_seed_default_texts('fr');
            foreach ($configured as $lc => $_) {
                if ($lc !== 'fr') {
                    pvs_seed_default_texts((string) $lc);
                }
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrf_ok()) {
                flash('Session expirée : réessayez.', 'err');
                return $this->redirect('/admin/languages.php');
            }
            $act = (string) ($_POST['act'] ?? '');
            $code = strtolower(trim((string) ($_POST['lang_code'] ?? '')));

            if ($act === 'add') {
                if (!isset($avail[$code]) || $code === 'fr') {
                    flash('Veuillez sélectionner une langue valide dans la liste.', 'err');
                    return $this->redirect('/admin/languages.php');
                }
                $activateNow  = !empty($_POST['activate_now']);
                $indexableNow = !empty($_POST['indexable_now']);
                if (pvs_add_language($code, $activateNow, $indexableNow)) {
                    pvs_seed_default_texts($code);
                    if ($code !== 'en' && empty(pvs_db_texts_for_lang('en'))) {
                        pvs_seed_default_texts('en');
                    }
                    $lbl = $avail[$code]['label'];
                    flash($activateNow
                      ? 'Langue « '.$lbl.' » ajoutée et activée (indexation Google : '.($indexableNow ? 'activée' : 'désactivée / noindex,follow par défaut').').'
                      : 'Langue « '.$lbl.' » ajoutée (actuellement désactivée). Activez-la quand vos traductions sont prêtes.');
                } else {
                    flash('Impossible d’ajouter cette langue.', 'err');
                }
                return $this->redirect('/admin/languages.php');
            }

            if ($act === 'toggle') {
                if ($code === 'fr' || !isset($configured[$code])) {
                    flash('La langue principale (Français) reste toujours active.', 'err');
                    return $this->redirect('/admin/languages.php');
                }
                $nextState = empty($configured[$code]['is_active']);
                pvs_toggle_language($code, $nextState);
                if ($nextState) {
                    pvs_seed_default_texts($code);
                    if ($code !== 'en' && empty(pvs_db_texts_for_lang('en'))) {
                        pvs_seed_default_texts('en');
                    }
                }
                $lbl = $configured[$code]['label'];
                flash($nextState
                  ? 'Langue « '.$lbl.' » activée : son drapeau est désormais affiché sur le site et son onglet d’édition est actif.'
                  : 'Langue « '.$lbl.' » désactivée : son drapeau est masqué sur le site public (vos traductions enregistrées sont conservées).');
                return $this->redirect('/admin/languages.php');
            }

            if ($act === 'toggle_index') {
                if ($code === 'fr' || !isset($configured[$code])) {
                    flash('Le Français reste toujours la langue principale indexée.', 'err');
                    return $this->redirect('/admin/languages.php');
                }
                $nextIdx = empty($configured[$code]['is_indexable']);
                if (pvs_toggle_language_indexing($code, $nextIdx)) {
                    $lbl = $configured[$code]['label'];
                    flash($nextIdx
                      ? 'Indexation Google activée pour la version '.strtoupper($code).' (« '.$lbl.' ») : URLs ajoutées à /sitemap.xml et balises hreflang activées.'
                      : 'Indexation Google désactivée pour la version '.strtoupper($code).' (« '.$lbl.' ») : balise noindex,follow active et URLs retirées de /sitemap.xml.');
                } else {
                    flash('Impossible d’enregistrer le réglage d’indexation.', 'err');
                }
                return $this->redirect('/admin/languages.php');
            }

            if ($act === 'save_indexing') {
                $posted = is_array($_POST['index_langs'] ?? null) ? array_map('strtolower', array_map('strval', $_POST['index_langs'])) : [];
                $okAll  = true;
                foreach ($configured as $lc => $lm) {
                    if (!empty($lm['is_default']) || $lc === 'fr') {
                        continue;
                    }
                    $wantIdx = in_array($lc, $posted, true);
                    if (!pvs_toggle_language_indexing($lc, $wantIdx)) {
                        $okAll = false;
                    }
                }
                flash(
                    $okAll
                    ? 'Réglages d’indexation Google par langue enregistrés (/sitemap.xml, robots et hreflang mis à jour).'
                    : 'Certains réglages d’indexation n’ont pas pu être enregistrés.',
                    $okAll ? 'ok' : 'err'
                );
                return $this->redirect('/admin/languages.php');
            }

            if ($act === 'delete') {
                if ($code === 'fr' || !isset($configured[$code])) {
                    flash('La langue par défaut ne peut pas être supprimée.', 'err');
                    return $this->redirect('/admin/languages.php');
                }
                $lbl = $configured[$code]['label'];
                pvs_delete_language($code);
                flash('Langue « '.$lbl.' » retirée de la liste des langues configurées.');
                return $this->redirect('/admin/languages.php');
            }
        }

        $configured = pvs_languages();
        $active     = pvs_active_languages();
        $indexable  = pvs_indexable_languages();
        $multiOn    = count($active) > 1;
        $secondaryLangs = array_filter($configured, static fn(array $l): bool => empty($l['is_default']) && ($l['code'] ?? '') !== 'fr');

        // Langues disponibles à l'ajout (non encore présentes dans $configured)
        $addable = [];
        foreach ($avail as $code => $meta) {
            if (!isset($configured[$code])) {
                $addable[$code] = $meta;
            }
        }

        // Compteurs de couverture (textes enregistrés en base + articles traduits)
        $articlesList = blog_all();
        $artTotal = count($articlesList);
        $artTranslatedCount = [];
        foreach ($articlesList as $sl => $artItem) {
            $sl = (string) ($artItem['slug'] ?? $sl);
            if ($sl === '') {
                continue;
            }
            foreach (pvs_entity_translated_langs('article', $sl) as $lc) {
                $artTranslatedCount[$lc] = ($artTranslatedCount[$lc] ?? 0) + 1;
            }
        }

        return get_defined_vars();
    }
}
