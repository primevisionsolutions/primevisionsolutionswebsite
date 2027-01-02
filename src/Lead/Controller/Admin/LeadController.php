<?php

declare(strict_types=1);

namespace App\Lead\Controller\Admin;

use App\Activity\Contract\ActivityLoggerInterface;
use App\Core\Http\HttpException;
use App\Core\Http\RedirectResponse;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Session\Session;
use App\Core\View\ViewFactory;
use App\Lead\Entity\Lead;
use App\Lead\Enum\LeadStatus;
use App\Lead\Repository\LeadRepository;
use App\Lead\Repository\LeadStatsRepository;
use App\Shared\Export\CsvExporter;
use App\Shared\Http\RequestInput;
use App\Shared\Text\AdminTranslations;
use App\Shared\Text\ParisDate;

/**
 * Gère le suivi, la recherche, le changement de statut, les notes et l'export CSV des demandes.
 */
final class LeadController
{
    public function __construct(
        private readonly LeadRepository $leadRepository,
        private readonly LeadStatsRepository $leadStats,
        private readonly CsvExporter $csvExporter,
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
        return $this->renderList($request, $this->requireLead((int) ($params['id'] ?? 0)));
    }

    /**
     * @param array<string, string> $params
     */
    public function update(Request $request, array $params): Response
    {
        $lead = $this->requireLead((int) ($params['id'] ?? 0));
        $action = $this->input->postString($request, 'action');
        if ($action === 'status') {
            return $this->handleStatusUpdate($request, $lead);
        }
        if ($action === 'notes') {
            return $this->handleNotesUpdate($request, $lead);
        }

        return Response::text('Action invalide.', 400);
    }

    public function export(Request $request): Response
    {
        $status = LeadStatus::tryFrom($this->input->queryString($request, 'status'));
        $search = trim($this->input->queryString($request, 'q'));
        $leads = $this->leadRepository->findAllFiltered($status, $search, $this->translations->matchServiceCodes($search));
        $rows = array_map(fn (Lead $lead): array => $this->exportRow($lead), $leads);

        $this->activityLogger->log('lead.export', 'csv', ['count' => count($rows)]);

        return $this->csvExporter->toResponse(
            'demandes-devis-' . gmdate('Y-m-d') . '.csv',
            ['reference', 'date', 'source', 'nom', 'email', 'telephone', 'entreprise', 'service', 'type', 'budget', 'delai', 'statut', 'email_envoye', 'message', 'notes'],
            $rows,
        );
    }

    private function handleStatusUpdate(Request $request, Lead $lead): Response
    {
        if (!$this->input->isOptionalPostStringValid($request, 'internal_notes')) {
            return Response::text('Champ internal_notes invalide.', 400);
        }

        $redirectUrl = '/admin/demandes/' . $lead->id . $this->input->buildPostFilterQuery($request);
        $status = LeadStatus::tryFrom($this->input->postString($request, 'status'));
        if ($status === null) {
            $this->session->flash('admin_toast', 'admin.follow_up.error.invalid_status');

            return new RedirectResponse($redirectUrl);
        }

        $notes = $this->input->postOptionalString($request, 'internal_notes');
        $this->leadRepository->updateStatusAndNotes($lead->id, $status, $notes);
        $this->activityLogger->log('lead.status', (string) $lead->id, ['status' => $status->value]);
        $label = mb_strtolower($this->translations->get($status->labelKey()), 'UTF-8');
        $this->session->flash('admin_toast', $this->translations->get('admin.follow_up.status_saved', ['status' => $label]));

        return new RedirectResponse($redirectUrl);
    }

    private function handleNotesUpdate(Request $request, Lead $lead): Response
    {
        if (!$this->input->isRequiredPostString($request, 'internal_notes')) {
            return Response::text('Champ internal_notes manquant ou invalide.', 400);
        }

        $this->leadRepository->updateNotes($lead->id, $this->input->postString($request, 'internal_notes'));
        $this->activityLogger->log('lead.notes', (string) $lead->id);
        $this->session->flash('admin_toast', 'admin.follow_up.note_saved');

        return new RedirectResponse('/admin/demandes/' . $lead->id . $this->input->buildPostFilterQuery($request));
    }

    /**
     * @return list<string>
     */
    private function exportRow(Lead $lead): array
    {
        return [
            $lead->reference,
            $this->parisDate->toDateTime($lead->createdAt),
            $this->translations->get('admin.leads.source.' . $lead->source->value, [], $lead->source->value),
            $lead->name,
            $lead->email,
            $lead->phone ?? '',
            $lead->company ?? '',
            $lead->serviceCode !== null ? $this->translations->get('admin.leads.service.' . $lead->serviceCode, [], $lead->serviceCode) : '',
            $this->detailLabel($lead, 'type', 'admin.leads.type.'),
            $this->detailLabel($lead, 'budget', 'admin.leads.budget.'),
            $this->detailLabel($lead, 'delai', 'admin.leads.delay.'),
            $this->translations->get($lead->status->labelKey(), [], $lead->status->value),
            $lead->mailSent ? 'Oui' : 'Non',
            $lead->message,
            $lead->internalNotes ?? '',
        ];
    }

    private function detailLabel(Lead $lead, string $field, string $prefix): string
    {
        $value = $lead->details[$field] ?? null;

        return is_string($value) && $value !== '' ? $this->translations->get($prefix . $value, [], '') : '';
    }

    private function requireLead(int $id): Lead
    {
        $lead = $id > 0 ? $this->leadRepository->findById($id) : null;
        if ($lead === null) {
            throw new HttpException(404, 'Demande introuvable.');
        }

        return $lead;
    }

    private function renderList(Request $request, ?Lead $selected): Response
    {
        $status = LeadStatus::tryFrom($this->input->queryString($request, 'status'));
        $search = trim($this->input->queryString($request, 'q'));
        $matchedServices = $this->translations->matchServiceCodes($search);

        $totalFiltered = $this->leadRepository->countFiltered($status, $search, $matchedServices);
        $totalPages = max(1, (int) ceil($totalFiltered / LeadRepository::PER_PAGE));
        $page = min(max(1, $this->input->queryInt($request, 'page', 1)), $totalPages);
        $items = $this->leadRepository->findPaginated($status, $search, $page, $matchedServices);
        $counts = $this->leadStats->countByStatus();

        $html = $this->views->create($request)->render('admin/follow-up/index', [
            'mode' => 'leads',
            'activeRoute' => 'admin_leads_index',
            'baseUrl' => '/admin/demandes',
            'exportUrl' => '/admin/demandes/export' . $this->input->buildFilterQuery($status !== null ? $status->value : '', $search),
            'statusFilter' => $status !== null ? $status->value : '',
            'search' => $search,
            'page' => $page,
            'totalPages' => $totalPages,
            'totalFiltered' => $totalFiltered,
            'totalAll' => array_sum($counts),
            'counts' => $counts,
            'statuses' => LeadStatus::cases(),
            'items' => $items,
            'selected' => $selected ?? ($items[0] ?? null),
            'detailOpen' => $request->attribute('_route') === 'admin_leads_show',
            'toast' => $this->session->consumeFlash('admin_toast'),
        ]);

        return Response::html($html);
    }
}
