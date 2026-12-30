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
use DateTimeImmutable;
use DateTimeZone;
use Throwable;

/**
 * Gère le suivi, le téléchargement des CV, l'export CSV et la suppression des candidatures.
 */
final class JobApplicationController
{
    /**
     * @param array<string, string> $labels
     */
    public function __construct(
        private readonly JobApplicationRepository $applicationRepository,
        private readonly CvStorageInterface $cvStorage,
        private readonly CsvExporter $csvExporter,
        private readonly CurrentAccountInterface $currentAccount,
        private readonly ActivityLoggerInterface $activityLogger,
        private readonly ViewFactory $views,
        private readonly Session $session,
        private readonly array $labels = [],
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
        $action = $this->postString($request, 'action');

        if ($action === 'delete') {
            return $this->handleDelete($request, $application);
        }
        if ($action !== 'status' && $action !== 'notes') {
            return Response::text('Action invalide.', 400);
        }

        $redirectUrl = '/admin/candidatures/' . $application->id . $this->buildPostQueryString($request);
        $notes = $this->postString($request, 'internal_notes');

        if ($action === 'status') {
            $status = ApplicationStatus::tryFrom($this->postString($request, 'status'));
            if ($status === null) {
                $this->session->flash('admin_toast', 'admin.follow_up.error.invalid_status');

                return new RedirectResponse($redirectUrl);
            }

            $this->applicationRepository->updateStatusAndNotes($application->id, $status, $notes);
            $this->activityLogger->log('application.status', (string) $application->id, ['status' => $status->value]);
            $label = mb_strtolower($this->labels[$status->labelKey()] ?? $status->value, 'UTF-8');
            $this->session->flash('admin_toast', str_replace('{status}', $label, $this->labels['admin.follow_up.status_saved'] ?? 'Statut enregistré : {status}.'));

            return new RedirectResponse($redirectUrl);
        }

        $this->applicationRepository->updateNotes($application->id, $notes);
        $this->activityLogger->log('application.notes', (string) $application->id);
        $this->session->flash('admin_toast', 'admin.follow_up.note_saved');

        return new RedirectResponse($redirectUrl);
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
        $status = ApplicationStatus::tryFrom($this->queryString($request, 'status'));
        $search = trim($this->queryString($request, 'q'));
        $applications = $this->applicationRepository->findAllFiltered($status, $search);

        $rows = [];
        foreach ($applications as $app) {
            $rows[] = [
                $app->reference,
                $this->toParisDateTime($app->createdAt),
                $app->offerTitle,
                $app->offerRef ?? '',
                $app->civility ?? '',
                $app->lastName,
                $app->firstName,
                $app->email,
                $app->phone,
                $app->cvOriginalName,
                $this->labels[$app->status->labelKey()] ?? $app->status->value,
                $app->adminMailSent ? 'Oui' : 'Non',
                $app->candidateMailSent ? 'Oui' : 'Non',
                $app->message ?? '',
                $app->internalNotes ?? '',
            ];
        }

        $this->activityLogger->log('application.export', 'csv', ['count' => count($rows)]);

        return $this->csvExporter->toResponse(
            'candidatures-' . gmdate('Y-m-d') . '.csv',
            ['reference', 'date', 'poste', 'ref_offre', 'civilite', 'nom', 'prenom', 'email', 'telephone', 'fichier_cv', 'statut', 'email_rh_envoye', 'email_candidat_envoye', 'message', 'notes_internes'],
            $rows,
        );
    }

    private function handleDelete(Request $request, JobApplication $application): Response
    {
        $actor = $this->currentAccount->account();
        if ($actor === null || !$actor->role->includes(AccountRole::Admin)) {
            throw new HttpException(403, 'Accès refusé.');
        }

        $filterQuery = $this->buildPostQueryString($request);
        if (!$this->cvStorage->delete($application->cvStoredName)) {
            $this->session->flash('admin_toast', 'admin.applications.error.cv_delete_failed');

            return new RedirectResponse('/admin/candidatures/' . $application->id . $filterQuery);
        }

        $this->applicationRepository->delete($application->id);
        $this->activityLogger->log('application.deleted', (string) $application->id);
        $this->session->flash('admin_toast', 'admin.applications.toast.deleted');

        return new RedirectResponse('/admin/candidatures' . $filterQuery);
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
        $statusRaw = $this->queryString($request, 'status');
        $status = ApplicationStatus::tryFrom($statusRaw);
        $search = trim($this->queryString($request, 'q'));

        $totalFiltered = $this->applicationRepository->countFiltered($status, $search);
        $totalPages = max(1, (int) ceil($totalFiltered / JobApplicationRepository::PER_PAGE));
        $page = min(max(1, $this->queryInt($request, 'page', 1)), $totalPages);

        $items = $this->applicationRepository->findPaginated($status, $search, $page);
        if ($selected === null && $items !== []) {
            $selected = $items[0];
        }

        $counts = $this->applicationRepository->countByStatus();
        $actor = $this->currentAccount->account();
        $canDelete = $actor !== null && $actor->role->includes(AccountRole::Admin);

        $html = $this->views->create($request)->render('admin/follow-up/index', [
            'mode' => 'applications',
            'activeRoute' => 'admin_applications_index',
            'baseUrl' => '/admin/candidatures',
            'exportUrl' => '/admin/candidatures/export' . $this->buildFilterQuery($status?->value ?? '', $search),
            'statusFilter' => $status?->value ?? '',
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
            'confirmDelete' => $canDelete && $selected !== null && $this->queryString($request, 'supprimer') === '1',
            'toast' => $this->session->consumeFlash('admin_toast'),
        ]);

        return Response::html($html);
    }

    private function toParisDateTime(string $utcDate): string
    {
        try {
            return (new DateTimeImmutable($utcDate, new DateTimeZone('UTC')))
                ->setTimezone(new DateTimeZone('Europe/Paris'))
                ->format('Y-m-d H:i:s');
        } catch (Throwable) {
            return $utcDate;
        }
    }

    private function queryString(Request $request, string $key): string
    {
        $value = $request->query($key, '');

        return is_string($value) ? $value : '';
    }

    private function queryInt(Request $request, string $key, int $default): int
    {
        $value = $request->query($key, $default);

        return (is_int($value) || (is_string($value) && ctype_digit($value))) ? (int) $value : $default;
    }

    private function postString(Request $request, string $key): string
    {
        $value = $request->post($key, '');

        return is_string($value) ? $value : '';
    }

    private function buildPostQueryString(Request $request): string
    {
        $query = array_filter([
            'status' => trim($this->postString($request, 'filter_status')),
            'q' => trim($this->postString($request, 'filter_q')),
            'page' => trim($this->postString($request, 'filter_page')),
        ], static fn (string $v): bool => $v !== '' && $v !== '1');

        return $query !== [] ? '?' . http_build_query($query) : '';
    }

    private function buildFilterQuery(string $status, string $search): string
    {
        $query = array_filter(['status' => $status, 'q' => $search], static fn (string $v): bool => $v !== '');

        return $query !== [] ? '?' . http_build_query($query) : '';
    }
}
