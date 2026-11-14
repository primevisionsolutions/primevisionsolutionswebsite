<?php

declare(strict_types=1);

namespace App\Admin\Screen;

use App\Admin\AdminScreen;
use App\Http\Request;
use App\Http\Response;
use App\Infrastructure\Database\Database;
use Throwable;

/**
 * Administration — Demandes de devis (/admin/contact-requests.php).
 * Traitement de l'écran ; l'affichage est dans resources/views/admin/contact-requests.php.
 */
final class ContactRequestsScreen extends AdminScreen
{
    protected const ACCESS = self::ACCESS_LOGIN;
    protected const VIEW = 'admin/contact-requests';

    /** @return Response|array<string, mixed> */
    protected function process(Request $request): Response|array
    {
        ['services' => $services] = $this->site;
        $labels = ['new' => 'Nouvelle', 'in_progress' => 'En cours', 'quote_sent' => 'Devis envoyé', 'won' => 'Gagnée', 'lost' => 'Perdue', 'spam' => 'Spam', 'closed' => 'Clôturée'];
        $tagCls = ['new' => 't-info', 'in_progress' => 't-warn', 'quote_sent' => 't-info', 'won' => 't-ok', 'lost' => 't-bad', 'spam' => 't-bad', 'closed' => ''];
        $f = (string) ($_GET['s'] ?? $_POST['fs'] ?? '');
        if (!isset($labels[$f])) {
            $f = '';
        }
        $q = trim((string) ($_GET['q'] ?? $_POST['fq'] ?? ''));
        if (mb_strlen($q) > 100) {
            $q = '';
        }
        $self = '/admin/contact-requests.php';
        $qs = http_build_query(array_filter(['s' => $f, 'q' => $q]));
        $dbReady = \App\Cms\CmsStore::databaseEnabled();
        $rows = [];
        $counts = array_fill_keys(array_keys($labels), 0);
        $err = '';

        if ($dbReady) {
            try {
                $db = Database::connection();

                if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                    if (!csrf_ok()) {
                        flash('Session expirée : réessayez.', 'err');
                        return $this->redirect($self);
                    }
                    $id = (int) ($_POST['id'] ?? 0);
                    $status = p('status');
                    $note = mb_substr(p('note'), 0, 2000);
                    if ($id > 0 && isset($labels[$status])) {
                        $db->prepare('UPDATE contact_requests SET status = :s, internal_notes = :n WHERE id = :id')->execute(['s' => $status, 'n' => $note !== '' ? $note : null, 'id' => $id]);
                        flash('Demande mise à jour : '.mb_strtolower($labels[$status]).'.');
                    }
                    return $this->redirect($self.($qs !== '' ? '?'.$qs : ''));
                }

                $where = ' WHERE 1=1';
                $args = [];
                if ($f !== '') {
                    $where .= ' AND status = :st';
                    $args['st'] = $f;
                }
                if ($q !== '') {
                    $where .= ' AND (name LIKE :q OR email LIKE :q OR company LIKE :q OR subject LIKE :q OR message LIKE :q)';
                    $args['q'] = '%'.addcslashes($q, '%_\\').'%';
                }

                if (($_GET['export'] ?? '') === '1') { // CSV (séparateur « ; », UTF-8 avec BOM pour Excel, protégé contre l'injection de formules / DDE)
                    $safe = fn($v) => preg_match('/^[\s\x00-\x1F]*[=+\-@|]/', (string) $v) ? "'".$v : (string) $v;
                    header('Content-Type: text/csv; charset=utf-8');
                    header('X-Content-Type-Options: nosniff');
                    header('Cache-Control: private, no-store');
                    header('Content-Disposition: attachment; filename="demandes-devis-'.date('Y-m-d').'.csv"');
                    $out = fopen('php://output', 'w');
                    fwrite($out, "\xEF\xBB\xBF");
                    fputcsv($out, ['date', 'nom', 'email', 'telephone', 'entreprise', 'service', 'statut', 'sujet', 'message', 'notes'], ';');
                    $ex = $db->prepare('SELECT created_at, name, email, phone, company, service_code, status, subject, message, internal_notes FROM contact_requests'.$where.' ORDER BY created_at DESC');
                    $ex->execute($args);
                    foreach ($ex as $r) {
                        fputcsv($out, array_map($safe, [$r['created_at'], $r['name'], $r['email'], $r['phone'] ?? '', $r['company'] ?? '', $services[$r['service_code']][0] ?? ($r['service_code'] ?? ''), $labels[$r['status']] ?? $r['status'], $r['subject'] ?? '', $r['message'], $r['internal_notes'] ?? '']), ';');
                    }
                    fclose($out);
                    exit;
                }

                foreach ($db->query('SELECT status, COUNT(*) c FROM contact_requests GROUP BY status') as $r) {
                    $counts[$r['status']] = (int) $r['c'];
                }
                $sel = $db->prepare('SELECT id, name, email, phone, company, subject, message, service_code, status, internal_notes, created_at FROM contact_requests'.$where.' ORDER BY created_at DESC LIMIT 300');
                $sel->execute($args);
                $rows = $sel->fetchAll();
            } catch (Throwable $e) {
                error_log('Contact admin: '.$e->getMessage());
                $err = 'Impossible de lire les demandes. Vérifiez la configuration MySQL et la table contact_requests.';
            }
        } else {
            $err = 'Configurez MySQL dans config/app.php pour activer le suivi des demandes.';
        }

        $all = array_sum($counts);

        return get_defined_vars();
    }
}
