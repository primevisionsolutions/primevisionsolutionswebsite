<?php

declare(strict_types=1);

namespace App\Career\Controller\Admin;

use App\Account\Contract\CurrentAccountInterface;
use App\Activity\Contract\ActivityLoggerInterface;
use App\Career\Contract\CvStorageInterface;
use App\Career\Entity\JobApplication;
use App\Career\Enum\ApplicationStatus;
use App\Career\Repository\JobApplicationRepository;
use App\Core\Http\FileResponse;
use App\Core\Http\HttpException;
use App\Core\Http\RedirectResponse;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Security\AccountRole;
use App\Core\Session\Session;
use App\Core\View\ViewFactory;
use App\Shared\Export\CsvExporter;
use App\Shared\Http\RequestInput;
use App\Shared\Text\AdminTranslations;
use App\Shared\Text\ParisDate;

/**
 * Gère le suivi, le téléchargement des CV, l'export CSV et la suppression des candidatures.
 */
final class JobApplicationController
{
    public function __construct(
        private readonly JobApplicationRepository $applicationRepository,
        private readonly CvStorageInterface $cvStorage,
        private readonly CsvExporter $csvExporter,
        private readonly CurrentAccountInterface $currentAccount,
        private readonly ActivityLoggerInterface $activityLogger,
        private readonly ViewFactory $views,
        private readonly Session $session,
        private readonly RequestInput $input,
        private readonly ParisDate $parisDate,
        private readonly AdminTranslations $translations,
    ) {
    }

    public function index(Request $request): Response
    {
        return $this->renderList($request, null);
    }

    /**
     * @param array<string, string> $params
     */
    public function show(Request $request, array $params): Response
    {
        return $this->renderList($request, $this->requireApplication((int) ($params['id'] ?? 0)));
    }

    /**
     * @param array<string, string> $params
     */
    public function update(Request $request, array $params): Response
    {
        $application = $this->requireApplication((int) ($params['id'] ?? 0));
        $action = $this->input->postString($request, 'action');
        if ($action === 'delete') {
            return $this->handleDelete($request, $application);
        }
        if ($action === 'status') {
            return $this->handleStatusUpdate($request, $application);
        }
        if ($action === 'notes') {
            return $this->handleNotesUpdate($request, $application);
        }

        return Response::text('Action invalide.', 400);
    }

    /**
     * @param array<string, string> $params
     */
    public function downloadCv(Request $request, array $params): Response
    {
        $application = $this->requireApplication((int) ($params['id'] ?? 0));
        $path = $this->cvStorage->resolvePath($application->cvStoredName);
        if ($path === null) {
            throw new HttpException(404, 'Fichier CV introuvable.');
        }

        $this->activityLogger->log('application.cv.download', (string) $application->id);
        $safeOriginal = preg_replace('/[^a-zA-Z0-9._-]/', '_', $application->cvOriginalName) ?: 'CV.pdf';

        return new FileResponse($path, 'CV_' . $application->reference . '_' . $safeOriginal, $application->cvMime, false);
    }

    public function export(Request $request): Response
    {
        $status = ApplicationStatus::tryFrom($this->input->queryString($request, 'status'));
        $search = trim($this->input->queryString($request, 'q'));
        $rows = array_map(fn (JobApplication $app): array => $this->exportRow($app), $this->applicationRepository->findAllFiltered($status, $search));

        $this->activityLogger->log('application.export', 'csv', ['count' => count($rows)]);

        return $this->csvExporter->toResponse(
            'candidatures-' . gmdate('Y-m-d') . '.csv',
            ['reference', 'date', 'poste', 'ref_offre', 'civilite', 'nom', 'prenom', 'email', 'telephone', 'fichier_cv', 'statut', 'email_rh_envoye', 'email_candidat_envoye', 'message', 'notes_internes'],
            $rows,
        );
    }

    private function handleStatusUpdate(Request $request, JobApplication $application): Response
    {
        if (!$this->input->isOptionalPostStringValid($request, 'internal_notes')) {
            return Response::text('Champ internal_notes invalide.', 400);
        }

        $redirectUrl = '/admin/candidatures/' . $application->id . $this->input->buildPostFilterQuery($request);
        $status = ApplicationStatus::tryFrom($this->input->postString($request, 'status'));
        if ($status === null) {
            $this->session->flash('admin_toast', 'admin.follow_up.error.invalid_status');

            return new RedirectResponse($redirectUrl);
        }

        $notes = $this->input->postOptionalString($request, 'internal_notes');
        $this->applicationRepository->updateStatusAndNotes($application->id, $status, $notes);
        $this->activityLogger->log('application.status', (string) $application->id, ['status' => $status->value]);
        $label = mb_strtolower($this->translations->get($status->labelKey()), 'UTF-8');
        $this->session->flash('admin_toast', $this->translations->get('admin.follow_up.status_saved', ['status' => $label]));

        return new RedirectResponse($redirectUrl);
    }

    private function handleNotesUpdate(Request $request, JobApplication $application): Response
    {
        if (!$this->input->isRequiredPostString($request, 'internal_notes')) {
            return Response::text('Champ internal_notes manquant ou invalide.', 400);
        }

        $this->applicationRepository->updateNotes($application->id, $this->input->postString($request, 'internal_notes'));
        $this->activityLogger->log('application.notes', (string) $application->id);
        $this->session->flash('admin_toast', 'admin.follow_up.note_saved');

        return new RedirectResponse('/admin/candidatures/' . $application->id . $this->input->buildPostFilterQuery($request));
    }

    private function handleDelete(Request $request, JobApplication $application): Response
    {
        if (!$this->isAdmin()) {
            throw new HttpException(403, 'Accès refusé.');
        }

        $filterQuery = $this->input->buildPostFilterQuery($request);
        if (!$this->cvStorage->delete($application->cvStoredName)) {
            $this->session->flash('admin_toast', 'admin.applications.error.cv_delete_failed');

            return new RedirectResponse('/admin/candidatures/' . $application->id . $filterQuery);
        }

        $this->applicationRepository->delete($application->id);
        $this->activityLogger->log('application.deleted', (string) $application->id);
        $this->session->flash('admin_toast', 'admin.applications.toast.deleted');

        return new RedirectResponse('/admin/candidatures' . $filterQuery);
    }

    /**
     * @return list<string>
     */
    private function exportRow(JobApplication $app): array
    {
        return [
            $app->reference,
            $this->parisDate->toDateTime($app->createdAt),
            $app->offerTitle,
            $app->offerRef ?? '',
            $app->civility ?? '',
            $app->lastName,
            $app->firstName,
            $app->email,
            $app->phone,
            $app->cvOriginalName,
            $this->translations->get($app->status->labelKey(), [], $app->status->value),
            $app->adminMailSent ? 'Oui' : 'Non',
            $app->candidateMailSent ? 'Oui' : 'Non',
            $app->message ?? '',
            $app->internalNotes ?? '',
        ];
    }

    private function isAdmin(): bool
    {
        $actor = $this->currentAccount->account();

        return $actor !== null && $actor->role->includes(AccountRole::Admin);
    }

    private function requireApplication(int $id): JobApplication
    {
        $application = $id > 0 ? $this->applicationRepository->findById($id) : null;
        if ($application === null) {
            throw new HttpException(404, 'Candidature introuvable.');
        }

        return $application;
    }

    private function renderList(Request $request, ?JobApplication $selected): Response
    {
        $status = ApplicationStatus::tryFrom($this->input->queryString($request, 'status'));
        $search = trim($this->input->queryString($request, 'q'));
        $totalFiltered = $this->applicationRepository->countFiltered($status, $search);
        $totalPages = max(1, (int) ceil($totalFiltered / JobApplicationRepository::PER_PAGE));
        $page = min(max(1, $this->input->queryInt($request, 'page', 1)), $totalPages);
        $items = $this->applicationRepository->findPaginated($status, $search, $page);
        $counts = $this->applicationRepository->countByStatus();
        $canDelete = $this->isAdmin();
        $selected ??= $items[0] ?? null;

        $html = $this->views->create($request)->render('admin/follow-up/index', [
            'mode' => 'applications',
            'activeRoute' => 'admin_applications_index',
            'baseUrl' => '/admin/candidatures',
            'exportUrl' => '/admin/candidatures/export' . $this->input->buildFilterQuery($status !== null ? $status->value : '', $search),
            'statusFilter' => $status !== null ? $status->value : '',
            'search' => $search,
            'page' => $page,
            'totalPages' => $totalPages,
            'totalFiltered' => $totalFiltered,
            'totalAll' => array_sum($counts),
            'counts' => $counts,
            'statuses' => ApplicationStatus::cases(),
            'items' => $items,
            'selected' => $selected,
            'detailOpen' => $request->attribute('_route') === 'admin_applications_show',
            'canDelete' => $canDelete,
            'confirmDelete' => $canDelete && $selected !== null && $this->input->queryString($request, 'supprimer') === '1',
            'toast' => $this->session->consumeFlash('admin_toast'),
        ]);

        return Response::html($html);
    }
}
