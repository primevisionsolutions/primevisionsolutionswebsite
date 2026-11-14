<?php

declare(strict_types=1);

namespace App\Admin\Screen;

use App\Admin\AdminScreen;
use App\Http\Request;
use App\Http\Response;

/**
 * Administration — Maillage interne (/admin/maillage.php).
 * Traitement de l'écran ; l'affichage est dans resources/views/admin/maillage.php.
 */
final class MaillageScreen extends AdminScreen
{
    protected const ACCESS = self::ACCESS_LOGIN;
    protected const VIEW = 'admin/maillage';

    /** @return Response|array<string, mixed> */
    protected function process(Request $request): Response|array
    {
        ['services' => $services] = $this->site;
        $allArticles = \App\Content\Blog::all();
        $allReals    = \App\Content\Portfolio::all();
        $allPages    = \App\Cms\CmsStore::pages(true);
        $allTools    = \App\Seo\InternalLinks::interactiveTools('fr');
        $today       = date('Y-m-d');
        $errs        = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrf_ok()) {
                flash('Session expirée : réessayez.', 'err');
                return $this->redirect('/admin/maillage.php');
            }
            $op = p('op');

            if ($op === 'toggle_global') {
                $show = !empty($_POST['show_related_links']);
                if (\App\Cms\TrustSettings::save(['show_related_links' => $show])) {
                    flash($show ? 'Blocs de maillage interne activés sur le site.' : 'Blocs de maillage interne désactivés sur le site.');
                    return $this->redirect('/admin/maillage.php');
                }
                $errs[] = 'Impossible d’enregistrer le réglage global.';
            }

            if ($op === 'save_service') {
                $sk = p('service_key');
                if (isset($services[$sk])) {
                    $cfg = \App\Seo\InternalLinks::live();
                    $postedArts = is_array($_POST['articles'] ?? null) ? array_map('strval', $_POST['articles']) : [];
                    $postedExs  = is_array($_POST['examples'] ?? null) ? array_map('strval', $_POST['examples']) : [];
                    $cfg['service_articles'][$sk] = array_values(array_filter($postedArts, static fn(string $a): bool => isset($allArticles[$a]) || preg_match('/^[a-z0-9-]+$/', $a)));
                    $cfg['service_examples'][$sk] = \App\Seo\InternalLinks::normStrList($postedExs, '/^(?:real:[a-z0-9-]+|tool:\/[a-z0-9-]+|page:[a-z0-9-]+)$/');
                    if (\App\Seo\InternalLinks::saveSeoLinks($cfg)) {
                        flash('Maillage bidirectionnel du service « '.$services[$sk][0].' » enregistré.');
                        return $this->redirect('/admin/maillage.php#svc-'.urlencode($sk));
                    }
                    $errs[] = 'Impossible d’enregistrer les relations en base.';
                }
            }
        }

        $trust = \App\Cms\TrustSettings::all();
        $cfg   = \App\Seo\InternalLinks::live();

        return get_defined_vars();
    }
}
