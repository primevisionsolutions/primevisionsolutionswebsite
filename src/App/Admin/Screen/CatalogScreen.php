<?php

declare(strict_types=1);

namespace App\Admin\Screen;

use App\Admin\AdminScreen;
use App\Http\Request;
use App\Http\Response;

/**
 * Administration — Catalogue (services et tarifs) (/admin/catalog.php).
 * Traitement de l'écran ; l'affichage est dans resources/views/admin/catalog.php.
 */
final class CatalogScreen extends AdminScreen
{
    protected const ACCESS = self::ACCESS_LOGIN;
    protected const VIEW = 'admin/catalog';

    /** @return Response|array<string, mixed> */
    protected function process(Request $request): Response|array
    {
        ['services' => $services, 'slugs' => $slugs, 'tarifs' => $tarifs, 'projects' => $projects, 'faq' => $faq] = $this->site;
        // Validation du catalogue avant enregistrement : structure, types, longueurs, pas de HTML.


        $errs = [];
        $catalog = $GLOBALS['__pvs_raw_catalog'] ?? \App\Cms\CmsStore::json('catalog.json');
        if (!$catalog) {
            $catalog = ['services' => $services,'slugs' => $slugs,'tarifs' => $tarifs,'projects' => $projects,'faq' => $faq];
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrf_ok()) {
                flash('Session expirée : réessayez.', 'err');
                return $this->redirect('/admin/catalog.php');
            }
            $raw = (string) ($_POST['catalog'] ?? '');
            $parsed = json_decode($raw, true);
            if (!is_array($parsed) || json_last_error() !== JSON_ERROR_NONE) {
                $errs[] = 'JSON invalide : vérifiez les virgules, guillemets et crochets.';
            } else {
                foreach (['services','slugs','tarifs','projects','faq'] as $key) {
                    if (!isset($parsed[$key]) || !is_array($parsed[$key])) {
                        $errs[] = "La section '$key' est obligatoire et doit être un tableau/objet JSON.";
                    }
                }
                if (!$errs) {
                    $errs = self::catalogCheck($parsed);
                }
                if (!$errs && \App\Cms\CmsStore::save('catalog.json', $parsed)) {
                    $syncFr = [];
                    foreach ($parsed['services'] as $ck => $cs) {
                        $syncFr["cat.svc.$ck.name"] = (string) $cs[0];
                        $syncFr["cat.svc.$ck.desc"] = (string) $cs[1];
                        foreach ($cs[2] as $cpi => $cpt) {
                            $syncFr["cat.svc.$ck.pt.$cpi"] = (string) $cpt;
                        }
                    }
                    foreach ($parsed['tarifs'] as $ck => [$cu, $coffs]) {
                        foreach ($coffs as $coi => $co) {
                            $syncFr["cat.trf.$ck.$coi.name"] = (string) $co[0];
                            $syncFr["cat.trf.$ck.$coi.delay"] = (string) $co[2];
                            foreach ($co[3] as $cfi => $cft) {
                                $syncFr["cat.trf.$ck.$coi.ft.$cfi"] = (string) $cft;
                            }
                        }
                    }
                    foreach ($parsed['faq'] as $cqi => $cqa) {
                        $syncFr["cat.faq.$cqi.q"] = (string) $cqa[0];
                        $syncFr["cat.faq.$cqi.a"] = (string) $cqa[1];
                    }
                    \App\I18n\SiteTexts::save('fr', $syncFr);
                    flash('Catalogue enregistré en base de données.');
                    return $this->redirect('/admin/catalog.php');
                } elseif (!$errs) {
                    $errs[] = 'Échec d’enregistrement. Vérifiez la connexion MySQL et les journaux PHP.';
                }
                if (is_array($parsed)) {
                    $catalog = $parsed;
                }
            }
        }

        return get_defined_vars();
    }

    public static function catalogCheck(array $c): array
    {
        $errs = [];
        $fixed = [
            'web'    => 'creation-site-web',
            'shop'   => 'creation-boutique-en-ligne',
            'app'    => 'application-sur-mesure',
            'mobile' => 'developpement-application-mobile-ios-android',
            'ai'     => 'chatbot-ia-et-automatisation',
            'data'   => 'analyse-ingenierie-donnees-data-science',
            'ux'     => 'design-ui-ux',
            'maint'  => 'maintenance-site-web',
        ];
        $codes = array_keys($fixed);
        sort($codes);
        $list = fn($v) => is_array($v) && array_is_list($v);
        $txt = function ($v, int $max, string $at, bool $empty = false) use (&$errs): void {
            if (!is_string($v) || (!$empty && trim($v) === '') || mb_strlen($v) > $max || preg_match('/[<>"\x00-\x1F\x7F]/', $v)) {
                $errs[] = "$at : texte invalide (max $max caractères, sans < > \" ni retour à la ligne).";
            }
        };
        foreach (['services','slugs','tarifs'] as $sec) {
            $have = array_keys($c[$sec]);
            sort($have);
            if ($have != $codes) {
                $errs[] = "La section '$sec' doit contenir exactement les codes web, shop, app, mobile, ai, data, ux, maint.";
            }
        }
        if ($errs) {
            return $errs;
        }
        foreach ($fixed as $k => $slug) {
            if (($c['slugs'][$k] ?? null) !== $slug) {
                $errs[] = "slugs.$k doit rester « $slug » (règles .htaccess en dur).";
            }
            $s = $c['services'][$k];
            if (!$list($s) || count($s) !== 3 || !$list($s[2])) {
                $errs[] = "services.$k : format [nom, description, [points]] attendu.";
            } else {
                $txt($s[0], 80, "services.$k nom");
                $txt($s[1], 300, "services.$k description");
                foreach ($s[2] as $i => $f) {
                    $txt($f, 120, "services.$k point ".($i + 1));
                }
            }
            $t = $c['tarifs'][$k];
            if (!$list($t) || count($t) !== 2 || !in_array($t[0], ['', '/mois'], true) || !$list($t[1]) || !$t[1]) {
                $errs[] = "tarifs.$k : format [unité, [offres]] attendu (unité '' ou '/mois', au moins une offre).";
                continue;
            }
            foreach ($t[1] as $j => $o) {
                $at = "tarifs.$k offre ".($j + 1);
                if (!$list($o) || count($o) < 4 || count($o) > 5 || !is_int($o[1]) || $o[1] < 0 || $o[1] > 1000000 || !$list($o[3])) {
                    $errs[] = "$at : format [nom, prix entier, délai, [points], 1 facultatif] attendu.";
                    continue;
                }
                $txt($o[0], 60, "$at nom");
                $txt($o[2], 40, "$at délai", true);
                foreach ($o[3] as $f) {
                    $txt($f, 120, "$at point");
                }
            }
        }
        foreach ($c['projects'] as $i => $p) {
            foreach (['titre','secteur','resultat'] as $f) {
                $txt(is_array($p) ? ($p[$f] ?? null) : null, 300, 'projects.'.($i + 1).".$f");
            }
        }
        foreach ($c['faq'] as $i => $q) {
            if (!$list($q) || count($q) !== 2) {
                $errs[] = 'faq.'.($i + 1).' : format [question, réponse] attendu.';
                continue;
            }
            $txt($q[0], 200, 'faq.'.($i + 1).' question');
            $txt($q[1], 600, 'faq.'.($i + 1).' réponse');
        }
        return $errs;
    }
}
