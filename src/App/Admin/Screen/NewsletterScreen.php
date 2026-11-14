<?php

declare(strict_types=1);

namespace App\Admin\Screen;

use App\Admin\AdminScreen;
use App\Http\Request;
use App\Http\Response;
use Throwable;

/**
 * Administration — Newsletter (/admin/newsletter.php).
 * Traitement de l'écran ; l'affichage est dans resources/views/admin/newsletter.php.
 */
final class NewsletterScreen extends AdminScreen
{
    protected const ACCESS = self::ACCESS_LOGIN;
    protected const VIEW = 'admin/newsletter';

    /** @return Response|array<string, mixed> */
    protected function process(Request $request): Response|array
    {
        // Administration de la newsletter : abonnés, statuts, export CSV des adresses confirmées, suppression.
        require_once SRC_PATH.'/Cms/newsletter.php';

        $ready = \App\Newsletter\NewsletterModule::ready();
        $rows = [];
        $n = ['all' => 0, 'confirmed' => 0, 'pending' => 0, 'unsubscribed' => 0];
        $err = '';
        $labels = ['confirmed' => 'Confirmé', 'pending' => 'En attente', 'unsubscribed' => 'Désinscrit'];
        $f = (string) ($_GET['s'] ?? '');
        if (!isset($labels[$f])) {
            $f = '';
        }
        $q = trim((string) ($_GET['q'] ?? ''));
        if (mb_strlen($q) > 100) {
            $q = '';
        }

        if ($ready) {
            try {
                $db = \App\Cms\CmsStore::database();
                if (($_GET['export'] ?? '') === '1') { // CSV des abonnés confirmés (séparateur « ; », UTF-8 avec BOM pour Excel)
                    $safe = fn($v) => preg_match('/^[\s\x00-\x1F]*[=+\-@|]/', (string) $v) ? "'".$v : (string) $v; // anti-injection de formules / DDE
                    header('Content-Type: text/csv; charset=utf-8');
                    header('X-Content-Type-Options: nosniff');
                    header('Cache-Control: private, no-store');
                    header('Content-Disposition: attachment; filename="newsletter-abonnes-'.date('Y-m-d').'.csv"');
                    $out = fopen('php://output', 'w');
                    fwrite($out, "\xEF\xBB\xBF");
                    fputcsv($out, ['email', 'confirme_le', 'source'], ';');
                    foreach ($db->query("SELECT email, confirmed_at, source FROM newsletter_subscribers WHERE status = 'confirmed' ORDER BY email") as $r) {
                        fputcsv($out, array_map($safe, [$r['email'], $r['confirmed_at'] ?? '', $r['source'] ?? '']), ';');
                    }
                    fclose($out);
                    exit;
                }
                if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                    if (!csrf_ok()) {
                        flash('Session expirée : réessayez.', 'err');
                        return $this->redirect('/admin/newsletter.php');
                    }
                    $id = (int) ($_POST['id'] ?? 0);
                    $op = p('op');
                    if ($id > 0 && $op === 'delete') {
                        $db->prepare('DELETE FROM newsletter_subscribers WHERE id = :i')->execute(['i' => $id]);
                        flash('Abonné supprimé.');
                    } elseif ($id > 0 && $op === 'unsub') {
                        $db->prepare("UPDATE newsletter_subscribers SET status = 'unsubscribed', unsubscribed_at = NOW() WHERE id = :i")->execute(['i' => $id]);
                        flash('Abonné désinscrit.');
                    }
                    return $this->redirect('/admin/newsletter.php'.($f !== '' ? '?s='.$f : ''));
                }
                foreach ($db->query('SELECT status, COUNT(*) c FROM newsletter_subscribers GROUP BY status') as $r) {
                    $n[$r['status']] = (int) $r['c'];
                    $n['all'] += (int) $r['c'];
                }
                $sql = 'SELECT id, email, status, source, created_at, confirmed_at FROM newsletter_subscribers WHERE 1=1';
                $args = [];
                if ($f !== '') {
                    $sql .= ' AND status = :st';
                    $args['st'] = $f;
                }
                if ($q !== '') {
                    $sql .= ' AND email LIKE :q';
                    $args['q'] = '%'.addcslashes($q, '%_\\').'%';
                }
                $st = $db->prepare($sql.' ORDER BY created_at DESC LIMIT 500');
                $st->execute($args);
                $rows = $st->fetchAll();
            } catch (Throwable $e) {
                error_log('Newsletter admin : '.$e->getMessage());
                $err = 'Impossible de lire les abonnés. Vérifiez la connexion MySQL.';
            }
        } else {
            $err = 'Configurez MySQL dans config/app.php pour activer la newsletter.';
        }

        return get_defined_vars();
    }
}
