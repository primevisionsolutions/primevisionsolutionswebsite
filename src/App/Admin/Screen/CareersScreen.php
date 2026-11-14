<?php

declare(strict_types=1);

namespace App\Admin\Screen;

use App\Admin\AdminScreen;
use App\Http\Request;
use App\Http\Response;

/**
 * Administration — Offres d’emploi et candidatures (/admin/careers.php).
 * Traitement de l'écran ; l'affichage est dans resources/views/admin/careers.php.
 */
final class CareersScreen extends AdminScreen
{
    protected const ACCESS = self::ACCESS_LOGIN;
    protected const VIEW = 'admin/careers';

    /** @return Response|array<string, mixed> */
    protected function process(Request $request): Response|array
    {
        require_once SRC_PATH.'/Cms/careers.php';

        $statusLabels = [
            'new'         => 'Nouvelle',
            'shortlisted' => 'Présélection',
            'interview'   => 'Entretien',
            'offer'       => 'Proposition',
            'hired'       => 'Recruté(e)',
            'rejected'    => 'Refusée',
            'spam'        => 'Spam',
        ];
        $statusTags = [
            'new'         => 't-info',
            'shortlisted' => 't-info',
            'interview'   => 't-warn',
            'offer'       => 't-ok',
            'hired'       => 't-ok',
            'rejected'    => '',
            'spam'        => 't-bad',
        ];
        $offerStatusLabels = [
            'published' => 'Publiée',
            'draft'     => 'Brouillon',
            'closed'    => 'Clôturée',
        ];
        $offerStatusTags = [
            'published' => 't-ok',
            'draft'     => 't-warn',
            'closed'    => '',
        ];

        // =========================================================================
        // 1. TÉLÉCHARGEMENT SÉCURISÉ D'UN CV (AUTHENTIFIÉ ADMIN UNIQUEMENT)
        // =========================================================================
        if (isset($_GET['download_cv']) && is_scalar($_GET['download_cv'])) {
            $appId = (int) $_GET['download_cv'];
            $app   = careers_application_find($appId);
            if (!$app) {
                flash('Candidature introuvable.', 'err');
                return $this->redirect('/admin/careers.php?tab=applications');
            }
            $cvPath = careers_cv_path((string) ($app['cv_stored_name'] ?? ''));
            if (!$cvPath || !is_file($cvPath)) {
                flash('Le fichier CV associé est introuvable sur le serveur.', 'err');
                return $this->redirect('/admin/careers.php?tab=applications');
            }
            $safePrefix = preg_replace('/[^a-zA-Z0-9_-]/', '_', $app['last_name'].'_'.$app['first_name']) ?: 'Candidat';
            $safeOrig   = preg_replace('/[^a-zA-Z0-9._-]/', '_', (string) $app['cv_original_name']) ?: 'CV.pdf';
            $dlName     = 'CV_'.$safePrefix.'_'.$safeOrig;
            $mime       = (string) ($app['cv_mime'] ?: 'application/octet-stream');

            header('Content-Type: '.$mime);
            header('X-Content-Type-Options: nosniff');
            header('Cache-Control: private, no-store, max-age=0');
            header('Content-Length: '.(string) filesize($cvPath));
            header('Content-Disposition: attachment; filename="'.$dlName.'"');
            readfile($cvPath);
            exit;
        }

        // =========================================================================
        // 2. EXPORT CSV DES CANDIDATURES
        // =========================================================================
        if (isset($_GET['export_csv'])) {
            $fStatus = isset($_GET['s']) && is_scalar($_GET['s']) ? (string) $_GET['s'] : 'all';
            $fOffer  = isset($_GET['offer']) && is_scalar($_GET['offer']) ? (string) $_GET['offer'] : 'all';
            $apps    = careers_applications_list(['status' => $fStatus, 'offer_slug' => $fOffer]);

            $csvSafe = static function (string $val): string {
                $v = str_replace(["\r\n", "\r"], "\n", trim($val));
                if ($v !== '' && in_array($v[0], ['=', '+', '-', '@', "\t"], true)) {
                    return "'".$v;
                }
                return $v;
            };

            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="candidatures-pvs-'.date('Y-m-d').'.csv"');
            $out = fopen('php://output', 'wb');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'Référence', 'Date', 'Poste détecté', 'Réf. Offre', 'Civilité',
                'Nom', 'Prénom', 'E-mail', 'Téléphone', 'Fichier CV', 'Statut RH',
                'E-mail RH envoyé', 'E-mail Candidat envoyé', 'Message candidat', 'Notes internes RH',
            ], ';');
            foreach ($apps as $a) {
                fputcsv($out, [
                    $csvSafe((string) ($a['reference'] ?? '')),
                    $csvSafe((string) ($a['created_at'] ?? '')),
                    $csvSafe((string) ($a['offer_title'] ?? '')),
                    $csvSafe((string) ($a['offer_ref'] ?? '')),
                    $csvSafe((string) ($a['civility'] ?? '')),
                    $csvSafe((string) ($a['last_name'] ?? '')),
                    $csvSafe((string) ($a['first_name'] ?? '')),
                    $csvSafe((string) ($a['email'] ?? '')),
                    $csvSafe((string) ($a['phone'] ?? '')),
                    $csvSafe((string) ($a['cv_original_name'] ?? '')),
                    $csvSafe($statusLabels[$a['status'] ?? 'new'] ?? (string) ($a['status'] ?? '')),
                    !empty($a['admin_mail_sent']) ? 'Oui' : 'Non',
                    !empty($a['candidate_mail_sent']) ? 'Oui' : 'Non',
                    $csvSafe((string) ($a['message'] ?? '')),
                    $csvSafe((string) ($a['internal_notes'] ?? '')),
                ], ';');
            }
            fclose($out);
            exit;
        }

        // =========================================================================
        // 3. ACTIONS POST (OFFRES D'EMPLOI & SUIVI DES CANDIDATURES)
        // =========================================================================
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            if (!csrf_ok()) {
                flash('Session expirée : réessayez.', 'err');
                return $this->redirect('/admin/careers.php');
            }
            $act = (string) ($_POST['action'] ?? '');

            if ($act === 'save_offer') {
                $origSlug = careers_clean_slug((string) ($_POST['orig_slug'] ?? ''));
                $titleIn  = trim((string) ($_POST['title'] ?? ''));
                $slugIn   = careers_clean_slug((string) ($_POST['slug'] ?? ''));
                if ($slugIn === '' && $titleIn !== '') {
                    $slugIn = careers_slugify($titleIn);
                }

                if ($titleIn === '' || $slugIn === '') {
                    flash('Veuillez renseigner au moins un intitulé de poste valide.', 'err');
                    return $this->redirect('/admin/careers.php?tab=offers&new=1');
                }

                // Récupération des traductions existantes + mise à jour éventuelle EN/IT
                $existing = $origSlug !== '' ? careers_offer_raw_find($origSlug) : careers_offer_raw_find($slugIn);
                $translations = is_array($existing['translations'] ?? null) ? $existing['translations'] : [];
                foreach (['en', 'it'] as $trLang) {
                    $trTitle     = trim((string) ($_POST['tr_title_'.$trLang] ?? ''));
                    $trMetaTitle = trim((string) ($_POST['tr_meta_title_'.$trLang] ?? ''));
                    $trDept      = trim((string) ($_POST['tr_dept_'.$trLang] ?? ''));
                    $trLoc       = trim((string) ($_POST['tr_loc_'.$trLang] ?? ''));
                    $trRem       = trim((string) ($_POST['tr_rem_'.$trLang] ?? ''));
                    $trSal       = trim((string) ($_POST['tr_sal_'.$trLang] ?? ''));
                    $trSum       = trim((string) ($_POST['tr_sum_'.$trLang] ?? ''));
                    $trDesc      = clean_html((string) ($_POST['tr_desc_'.$trLang] ?? ''));
                    $trMiss      = careers_parse_lines((string) ($_POST['tr_miss_'.$trLang] ?? ''));
                    $trProf      = careers_parse_lines((string) ($_POST['tr_prof_'.$trLang] ?? ''));
                    $trBen       = careers_parse_lines((string) ($_POST['tr_ben_'.$trLang] ?? ''));

                    if ($trTitle !== '' || $trMetaTitle !== '' || $trSum !== '' || $trDesc !== '' || $trMiss) {
                        $translations[$trLang] = array_merge($translations[$trLang] ?? [], [
                            'title'         => $trTitle,
                            'meta_title'    => $trMetaTitle,
                            'department'    => $trDept,
                            'location'      => $trLoc,
                            'remote_policy' => $trRem,
                            'salary'        => $trSal,
                            'summary'       => $trSum,
                            'description'   => $trDesc,
                            'missions'      => $trMiss,
                            'profile_reqs'  => $trProf,
                            'benefits'      => $trBen,
                        ]);
                    }
                }

                $payload = [
                    'slug'          => $slugIn,
                    'reference'     => trim((string) ($_POST['reference'] ?? '')),
                    'title'         => $titleIn,
                    'meta_title'    => trim((string) ($_POST['meta_title'] ?? '')),
                    'department'    => trim((string) ($_POST['department'] ?? 'Ingénierie & Tech')),
                    'contract_type' => trim((string) ($_POST['contract_type'] ?? 'CDI')),
                    'location'      => trim((string) ($_POST['location'] ?? 'Paris (75008)')),
                    'remote_policy' => trim((string) ($_POST['remote_policy'] ?? 'Télétravail possible')),
                    'work_hours'    => trim((string) ($_POST['work_hours'] ?? '35h / semaine')),
                    'salary'        => trim((string) ($_POST['salary'] ?? 'Selon l’expérience')),
                    'experience'    => trim((string) ($_POST['experience'] ?? '')),
                    'skills'        => trim((string) ($_POST['skills'] ?? '')),
                    'summary'       => trim((string) ($_POST['summary'] ?? '')),
                    'description'   => clean_html((string) ($_POST['description'] ?? '')),
                    'missions'      => careers_parse_lines((string) ($_POST['missions'] ?? '')),
                    'profile_reqs'  => careers_parse_lines((string) ($_POST['profile_reqs'] ?? '')),
                    'benefits'      => careers_parse_lines((string) ($_POST['benefits'] ?? '')),
                    'translations'  => $translations,
                    'is_featured'   => !empty($_POST['is_featured']),
                    'status'        => in_array(($_POST['status'] ?? ''), ['published', 'draft', 'closed'], true) ? (string) $_POST['status'] : 'published',
                    'published_at'  => (string) ($_POST['published_at'] ?? date('Y-m-d')),
                ];

                if (careers_offer_save($payload, $origSlug)) {
                    flash('Offre d’emploi « '.$titleIn.' » enregistrée avec succès.');
                    return $this->redirect('/admin/careers.php?tab=offers');
                } else {
                    flash('Impossible d’enregistrer l’offre d’emploi. Vérifiez l’identifiant URL.', 'err');
                    return $this->redirect('/admin/careers.php?tab=offers&edit='.rawurlencode($origSlug ?: $slugIn));
                }
            }

            if ($act === 'delete_offer') {
                $delSlug = careers_clean_slug((string) ($_POST['slug'] ?? ''));
                if ($delSlug !== '' && careers_offer_delete($delSlug)) {
                    flash('Offre d’emploi supprimée.');
                } else {
                    flash('Suppression impossible.', 'err');
                }
                return $this->redirect('/admin/careers.php?tab=offers');
            }

            if ($act === 'seed_offers') {
                $added = careers_seed_defaults(false);
                flash($added > 0 ? $added.' offre(s) de démonstration ajoutée(s).' : 'Toutes les offres de démonstration sont déjà présentes.');
                return $this->redirect('/admin/careers.php?tab=offers');
            }

            if ($act === 'update_application') {
                $appId  = (int) ($_POST['app_id'] ?? 0);
                $status = (string) ($_POST['status'] ?? 'new');
                $notes  = (string) ($_POST['internal_notes'] ?? '');
                if (careers_application_update($appId, $status, $notes)) {
                    flash('Suivi de la candidature mis à jour.');
                } else {
                    flash('Mise à jour impossible.', 'err');
                }
                $retStatus = isset($_POST['return_s']) ? (string) $_POST['return_s'] : 'all';
                $retOffer  = isset($_POST['return_offer']) ? (string) $_POST['return_offer'] : 'all';
                return $this->redirect('/admin/careers.php?tab=applications&s='.rawurlencode($retStatus).'&offer='.rawurlencode($retOffer).'&view='.$appId);
            }

            if ($act === 'delete_application') {
                $appId = (int) ($_POST['app_id'] ?? 0);
                if (careers_application_delete($appId)) {
                    flash('Candidature et fichier CV supprimés définitivement (RGPD).');
                } else {
                    flash('Suppression impossible.', 'err');
                }
                return $this->redirect('/admin/careers.php?tab=applications');
            }
        }

        // =========================================================================
        // 4. DONNÉES D'AFFICHAGE
        // =========================================================================
        $tab       = (isset($_GET['tab']) && $_GET['tab'] === 'applications') ? 'applications' : 'offers';
        $allOffers = careers_offers_raw_all(true);
        $appCounts = careers_application_counts();
        $byOffer   = careers_application_counts_by_offer();

        $editSlug  = isset($_GET['edit']) && is_scalar($_GET['edit']) ? careers_clean_slug((string) $_GET['edit']) : '';
        $isNew     = isset($_GET['new']);
        $editOffer = $editSlug !== '' ? careers_offer_raw_find($editSlug) : null;

        if ($isNew && !$editOffer) {
            $editOffer = careers_normalize_offer([
                'slug'          => '',
                'reference'     => 'PVS-'.strtoupper(substr(bin2hex(random_bytes(2)), 0, 4)),
                'title'         => '',
                'department'    => 'Ingénierie & Tech',
                'contract_type' => 'CDI',
                'location'      => 'Paris (75008)',
                'remote_policy' => 'Télétravail possible (2 à 3 j/sem.)',
                'work_hours'    => '35h / semaine',
                'salary'        => 'Selon l’expérience',
                'experience'    => '2 à 5 ans d’expérience',
                'skills'        => '',
                'summary'       => '',
                'description'   => '',
                'missions'      => [],
                'profile_reqs'  => [],
                'benefits'      => [
                    'Poste basé à Paris 8e (25 rue de Ponthieu) avec télétravail possible',
                    'Rythme de travail équilibré de 35h / semaine',
                    'Rémunération attractive définie selon votre expérience',
                    'Mutuelle santé, titres-restaurant et remboursement Pass Navigo 50 %',
                ],
                'is_featured'   => false,
                'status'        => 'published',
                'published_at'  => date('Y-m-d'),
            ]);
        }

        return get_defined_vars();
    }
}
