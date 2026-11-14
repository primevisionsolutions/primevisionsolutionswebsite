<?php

declare(strict_types=1);

namespace App\Admin\Screen;

use App\Admin\AdminScreen;
use App\Http\Request;
use App\Http\Response;
use Throwable;

/**
 * Administration — Tableau de bord (/admin/index.php).
 * Traitement de l'écran ; l'affichage est dans resources/views/admin/index.php.
 */
final class IndexScreen extends AdminScreen
{
    protected const ACCESS = self::ACCESS_LOGIN;
    protected const VIEW = 'admin/index';

    /** @return Response|array<string, mixed> */
    protected function process(Request $request): Response|array
    {
        require_once SRC_PATH.'/Cms/newsletter.php';

        $today = date('Y-m-d');
        $now = time();
        $jours = ['dimanche','lundi','mardi','mercredi','jeudi','vendredi','samedi'];
        $ucfirst = fn(string $s) => mb_strtoupper(mb_substr($s, 0, 1)).mb_substr($s, 1);

        // ---- Articles, pages, réalisations, clients
        $all = \App\Content\Blog::all();
        $n = ['pub' => 0, 'prog' => 0, 'brou' => 0];
        foreach ($all as $a) {
            if (!empty($a['draft'])) {
                $n['brou']++;
            } elseif ($a['date'] > $today) {
                $n['prog']++;
            } else {
                $n['pub']++;
            }
        }
        $recent = $all;
        uasort($recent, fn($x, $y) => strcmp($y['date'], $x['date']));
        $recent = array_slice($recent, 0, 5, true);
        $rz = \App\Content\Portfolio::all();
        $rzPub = count(array_filter($rz, fn($r) => empty($r['draft'])));
        $clients = count(\App\Cms\CmsStore::clients()['items']);
        $pages = \App\Cms\CmsStore::pages(true);

        // ---- Demandes de devis et newsletter (MySQL)
        $labels = ['new' => 'Nouvelle', 'in_progress' => 'En cours', 'quote_sent' => 'Devis envoyé', 'won' => 'Gagnée', 'lost' => 'Perdue', 'spam' => 'Spam', 'closed' => 'Clôturée'];
        $tagCls = ['new' => 't-info', 'in_progress' => 't-warn', 'quote_sent' => 't-info', 'won' => 't-ok', 'lost' => 't-bad', 'spam' => 't-bad', 'closed' => ''];
        $st = array_fill_keys(array_keys($labels), 0);
        $total = 0;
        $latest = [];
        $weeks = array_fill(0, 8, 0);
        $last30 = 0;
        $nl = ['confirmed' => 0, 'pending' => 0, 'unsubscribed' => 0];
        $dbErr = '';
        $dbOn = \App\Cms\CmsStore::databaseEnabled();
        if ($dbOn) {
            try {
                $db = \App\Cms\CmsStore::database();
                foreach ($db->query('SELECT status, COUNT(*) c FROM contact_requests GROUP BY status') as $r) {
                    $st[$r['status']] = (int) $r['c'];
                    $total += (int) $r['c'];
                }
                $latest = $db->query('SELECT id, name, email, subject, service_code, status, created_at FROM contact_requests ORDER BY created_at DESC LIMIT 6')->fetchAll();
                foreach ($db->query('SELECT created_at FROM contact_requests WHERE created_at >= (NOW() - INTERVAL 56 DAY)') as $r) {
                    $age = $now - (int) strtotime((string) $r['created_at']);
                    $w = 7 - (int) floor(max(0, $age) / 604800);
                    if ($w >= 0 && $w <= 7) {
                        $weeks[$w]++;
                    }
                    if ($age <= 30 * 86400) {
                        $last30++;
                    }
                }
                if (\App\Newsletter\NewsletterModule::ready()) {
                    foreach ($db->query('SELECT status, COUNT(*) c FROM newsletter_subscribers GROUP BY status') as $r) {
                        $nl[$r['status']] = (int) $r['c'];
                    }
                }
            } catch (Throwable $e) {
                error_log('Admin dashboard: '.$e->getMessage());
                $dbErr = 'Certaines statistiques n’ont pas pu être lues. Vérifiez la connexion MySQL.';
            }
        }
        $handled = $total - $st['spam'];
        $winRate = $handled > 0 ? (int) round($st['won'] / $handled * 100) : 0;
        $maxW = max(1, ...$weeks);

        $me = current_admin();
        $usersCount = \App\Admin\AdminUsers::count();
        require_once SRC_PATH.'/Cms/careers.php';
        $openOffersCount = count(\App\Careers\CareerStore::offersPublished('fr'));
        $appCounts       = \App\Careers\CareerStore::applicationCounts();

        // ---- Contrôles du site
        $checks = [];
        $checks[] = $dbOn ? ['ok', 'Base de données MySQL active', 'Les contenus, demandes et comptes utilisateurs ('.$usersCount.') sont dans MySQL.'] : ['wn', 'Mode fichiers JSON', 'MySQL n’est pas configuré : les demandes de devis ne sont pas suivies ici (config/app.php).'];
        if (is_file(ROOT.'/diagnostic.php')) {
            $checks[] = ['er', 'diagnostic.php présent', 'Ce fichier affiche des informations techniques à tout le monde. Supprimez-le du serveur.'];
        }
        if (is_file(DATA_DIR.'/install-key.txt')) {
            $checks[] = ['er', 'Code d’installation encore présent', 'Supprimez storage/data/install-key.txt du serveur.'];
        }
        $checks[] = TURNSTILE_SITE !== '' ? ['ok', 'Anti-spam Cloudflare actif', 'Le formulaire de contact est protégé par Turnstile.'] : ['wn', 'Anti-spam simplifié', 'Renseignez les clés Turnstile dans config/app.php pour une meilleure protection.'];
        $checks[] = PHONE !== '' ? ['ok', 'Téléphone renseigné', PHONE] : ['wn', 'Téléphone non renseigné', 'Il n’apparaît ni dans la barre du haut ni dans le pied de page.'];
        $checks[] = SCHEMA_WITH_ADDRESS ? ['ok', 'Adresse envoyée à Google', ADDR_STREET.', '.ADDR_CITY] : ['wn', 'Adresse non transmise à Google', 'Activez-la dans Coordonnées si le siège est réel et vérifiable.'];
        $trustDash = \App\Cms\TrustSettings::all();
        $checks[] = ['ok', 'Confiance & EEAT (Accueil)', 'Bandeau de réassurance : '.($trustDash['show_reassurance'] ? 'activé' : 'désactivé').' · Section « Ils nous font confiance » : '.($trustDash['show_clients'] ? 'activée' : 'désactivée').'.'];
        $activeLangs = \App\I18n\Languages::active();
        $idxLangsDash = \App\I18n\Languages::indexable();
        $langNames = implode(', ', array_map(static fn(array $l): string => (string) $l['label'], $activeLangs));
        $idxNames  = implode(', ', array_map(static fn(array $l): string => strtoupper((string) $l['code']), $idxLangsDash));
        $checks[] = ['ok', count($activeLangs) > 1 ? 'Multilingue actif ('.count($activeLangs).' langues · Indexées : '.$idxNames.')' : 'Langue active : Français (indexée)', count($activeLangs) > 1 ? 'Drapeaux visibles : '.$langNames.' · Indexation Google : '.$idxNames.'.' : 'Aucun drapeau affiché tant qu’une seule langue est active (modifiable dans Langues).'];
        if ($n['brou'] > 0) {
            $checks[] = ['wn', $n['brou'].' article'.($n['brou'] > 1 ? 's' : '').' en brouillon ou masqué'.($n['brou'] > 1 ? 's' : ''), 'Ils ne sont pas visibles sur le site.'];
        }
        if ($n['prog'] > 0) {
            $checks[] = ['ok', $n['prog'].' publication'.($n['prog'] > 1 ? 's' : '').' programmée'.($n['prog'] > 1 ? 's' : ''), 'Elles seront mises en ligne à leur date.'];
        }

        return get_defined_vars();
    }
}
