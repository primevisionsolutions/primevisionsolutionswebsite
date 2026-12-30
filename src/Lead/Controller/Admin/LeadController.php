<?php

declare(strict_types=1);

namespace App\Lead\Controller\Admin;

use App\Activity\Contract\ActivityLoggerInterface;
use App\Core\Http\HttpException;
use App\Core\Http\JsonResponse;
use App\Core\Http\RedirectResponse;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Session\Session;
use App\Core\View\ViewFactory;
use App\Lead\Entity\Lead;
use App\Lead\Enum\LeadStatus;
use App\Lead\Repository\LeadRepository;
use App\Shared\Export\CsvExporter;

/**
 * Gère le suivi, la recherche, le changement de statut, les notes et l'export CSV des demandes.
 */
final class LeadController
{
    public function __construct(
        private readonly LeadRepository $leadRepository,
        private readonly CsvExporter $csvExporter,
        private readonly ActivityLoggerInterface $activityLogger,
        private readonly ViewFactory $views,
        private readonly Session $session,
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
        $id = (int) ($params['id'] ?? 0);
        $lead = $id > 0 ? $this->leadRepository->findById($id) : null;
        if ($lead === null) {
            throw new HttpException(404, 'Demande introuvable.');
        }

        return $this->renderList($request, $lead);
    }

    /**
     * @param array<string, string> $params
     */
    public function update(Request $request, array $params): Response
    {
        $id = (int) ($params['id'] ?? 0);
        $lead = $id > 0 ? $this->leadRepository->findById($id) : null;
        if ($lead === null) {
            throw new HttpException(404, 'Demande introuvable.');
        }

        $action = (string) $request->post('action', 'notes');
        $messageKey = 'admin.follow_up.note_saved';

        if ($action === 'status') {
            $status = LeadStatus::tryFrom((string) $request->post('status', ''));
            if ($status !== null) {
                $this->leadRepository->updateStatus($lead->id, $status);
                $this->activityLogger->log('lead.status', (string) $lead->id, ['status' => $status->value]);
                $messageKey = 'admin.follow_up.status_saved';
            }
        } else {
            $notes = (string) $request->post('internal_notes', '');
            $this->leadRepository->updateNotes($lead->id, $notes);
            $this->activityLogger->log('lead.notes', (string) $lead->id);
        }

        if ($request->isJson()) {
            return new JsonResponse(['ok' => true, 'messageKey' => $messageKey]);
        }

        $this->session->flash('admin_toast', $messageKey);
        $query = $this->buildQueryString($request);

        return new RedirectResponse('/admin/demandes/' . $lead->id . $query);
    }

    public function export(Request $request): Response
    {
        $status = LeadStatus::tryFrom((string) $request->query('status', ''));
        $search = trim((string) $request->query('q', ''));
        $leads = $this->leadRepository->findAllFiltered($status, $search);

        $rows = [];
        foreach ($leads as $lead) {
            $rows[] = [
                $lead->reference,
                $lead->createdAt,
                $lead->source->value,
                $lead->name,
                $lead->email,
                $lead->phone ?? '',
                $lead->company ?? '',
                $lead->serviceCode ?? '',
                $lead->status->value,
                $lead->mailSent ? 'Oui' : 'Non',
                $lead->message,
                $lead->internalNotes ?? '',
            ];
        }

        $this->activityLogger->log('lead.export', 'csv', ['count' => count($rows)]);

        return $this->csvExporter->toResponse(
            'demandes-devis-' . gmdate('Y-m-d') . '.csv',
            ['reference', 'date_utc', 'source', 'nom', 'email', 'telephone', 'entreprise', 'service', 'statut', 'email_envoye', 'message', 'notes'],
            $rows,
        );
    }

    private function renderList(Request $request, ?Lead $selected): Response
    {
        $statusRaw = (string) $request->query('status', '');
        $status = LeadStatus::tryFrom($statusRaw);
        $search = trim((string) $request->query('q', ''));

        $totalFiltered = $this->leadRepository->countFiltered($status, $search);
        $totalPages = max(1, (int) ceil($totalFiltered / LeadRepository::PER_PAGE));
        $page = $this->clampPage((int) $request->query('page', 1), $totalPages);

        $items = $this->leadRepository->findPaginated($status, $search, $page);
        if ($selected === null && $items !== []) {
            $selected = $items[0];
        }

        $counts = $this->leadRepository->countByStatus();
        $totalAll = array_sum($counts);

        $html = $this->views->create($request)->render('admin/follow-up/index', [
            'mode' => 'leads',
            'activeRoute' => 'admin_leads_index',
            'baseUrl' => '/admin/demandes',
            'exportUrl' => '/admin/demandes/export' . $this->buildFilterQuery($statusRaw, $search),
            'statusFilter' => $status?->value ?? '',
            'search' => $search,
            'page' => $page,
            'totalPages' => $totalPages,
            'totalFiltered' => $totalFiltered,
            'totalAll' => $totalAll,
            'counts' => $counts,
            'statuses' => LeadStatus::cases(),
            'items' => $items,
            'selected' => $selected,
            'detailOpen' => $request->attribute('_route') === 'admin_leads_show',
            'toast' => $this->session->consumeFlash('admin_toast'),
        ]);

        return Response::html($html);
    }

    private function clampPage(int $page, int $totalPages): int
    {
        if ($page < 1) {
            return 1;
        }

        return min($page, $totalPages);
    }

    private function buildQueryString(Request $request): string
    {
        $query = array_filter([
            'status' => trim((string) $request->post('filter_status', '')),
            'q' => trim((string) $request->post('filter_q', '')),
            'page' => trim((string) $request->post('filter_page', '')),
        ], static fn (string $v): bool => $v !== '' && $v !== '1');

        return $query !== [] ? '?' . http_build_query($query) : '';
    }

    private function buildFilterQuery(string $status, string $search): string
    {
        $query = array_filter([
            'status' => $status,
            'q' => $search,
        ], static fn (string $v): bool => $v !== '');

        return $query !== [] ? '?' . http_build_query($query) : '';
    }
}
