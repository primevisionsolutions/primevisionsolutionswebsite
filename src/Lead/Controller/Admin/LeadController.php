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
use DateTimeImmutable;
use DateTimeZone;
use Throwable;

/**
 * Gère le suivi, la recherche, le changement de statut, les notes et l'export CSV des demandes.
 */
final class LeadController
{
    /**
     * @param array<string, string> $labels
     */
    public function __construct(
        private readonly LeadRepository $leadRepository,
        private readonly LeadStatsRepository $leadStats,
        private readonly CsvExporter $csvExporter,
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

        $action = $this->postString($request, 'action');
        if ($action !== 'status' && $action !== 'notes') {
            return Response::text('Action invalide.', 400);
        }

        $redirectUrl = '/admin/demandes/' . $lead->id . $this->buildPostQueryString($request);
        $notes = $this->postString($request, 'internal_notes');

        if ($action === 'status') {
            $status = LeadStatus::tryFrom($this->postString($request, 'status'));
            if ($status === null) {
                $this->session->flash('admin_toast', 'admin.follow_up.error.invalid_status');

                return new RedirectResponse($redirectUrl);
            }

            $this->leadRepository->updateStatusAndNotes($lead->id, $status, $notes);
            $this->activityLogger->log('lead.status', (string) $lead->id, ['status' => $status->value]);
            $label = mb_strtolower($this->labels[$status->labelKey()] ?? $status->value, 'UTF-8');
            $this->session->flash('admin_toast', str_replace('{status}', $label, $this->labels['admin.follow_up.status_saved'] ?? 'Statut enregistré : {status}.'));

            return new RedirectResponse($redirectUrl);
        }

        $this->leadRepository->updateNotes($lead->id, $notes);
        $this->activityLogger->log('lead.notes', (string) $lead->id);
        $this->session->flash('admin_toast', 'admin.follow_up.note_saved');

        return new RedirectResponse($redirectUrl);
    }

    public function export(Request $request): Response
    {
        $status = LeadStatus::tryFrom($this->queryString($request, 'status'));
        $search = trim($this->queryString($request, 'q'));
        $matchedServices = $this->matchServiceCodes($search);
        $leads = $this->leadRepository->findAllFiltered($status, $search, $matchedServices);

        $rows = [];
        foreach ($leads as $lead) {
            $rows[] = [
                $lead->reference,
                $this->toParisDateTime($lead->createdAt),
                $this->label('admin.leads.source.', $lead->source->value),
                $lead->name,
                $lead->email,
                $lead->phone ?? '',
                $lead->company ?? '',
                $lead->serviceCode !== null ? $this->label('admin.leads.service.', $lead->serviceCode) : '',
                $this->detailLabel($lead, 'type', 'admin.leads.type.'),
                $this->detailLabel($lead, 'budget', 'admin.leads.budget.'),
                $this->detailLabel($lead, 'delai', 'admin.leads.delay.'),
                $this->labels[$lead->status->labelKey()] ?? $lead->status->value,
                $lead->mailSent ? 'Oui' : 'Non',
                $lead->message,
                $lead->internalNotes ?? '',
            ];
        }

        $this->activityLogger->log('lead.export', 'csv', ['count' => count($rows)]);

        return $this->csvExporter->toResponse(
            'demandes-devis-' . gmdate('Y-m-d') . '.csv',
            ['reference', 'date', 'source', 'nom', 'email', 'telephone', 'entreprise', 'service', 'type', 'budget', 'delai', 'statut', 'email_envoye', 'message', 'notes'],
            $rows,
        );
    }

    private function renderList(Request $request, ?Lead $selected): Response
    {
        $statusRaw = $this->queryString($request, 'status');
        $status = LeadStatus::tryFrom($statusRaw);
        $search = trim($this->queryString($request, 'q'));
        $matchedServices = $this->matchServiceCodes($search);

        $totalFiltered = $this->leadRepository->countFiltered($status, $search, $matchedServices);
        $totalPages = max(1, (int) ceil($totalFiltered / LeadRepository::PER_PAGE));
        $page = min(max(1, $this->queryInt($request, 'page', 1)), $totalPages);

        $items = $this->leadRepository->findPaginated($status, $search, $page, $matchedServices);
        if ($selected === null && $items !== []) {
            $selected = $items[0];
        }

        $counts = $this->leadStats->countByStatus();

        $html = $this->views->create($request)->render('admin/follow-up/index', [
            'mode' => 'leads',
            'activeRoute' => 'admin_leads_index',
            'baseUrl' => '/admin/demandes',
            'exportUrl' => '/admin/demandes/export' . $this->buildFilterQuery($status?->value ?? '', $search),
            'statusFilter' => $status?->value ?? '',
            'search' => $search,
            'page' => $page,
            'totalPages' => $totalPages,
            'totalFiltered' => $totalFiltered,
            'totalAll' => array_sum($counts),
            'counts' => $counts,
            'statuses' => LeadStatus::cases(),
            'items' => $items,
            'selected' => $selected,
            'detailOpen' => $request->attribute('_route') === 'admin_leads_show',
            'toast' => $this->session->consumeFlash('admin_toast'),
        ]);

        return Response::html($html);
    }

    /**
     * @return list<string>
     */
    private function matchServiceCodes(string $search): array
    {
        if ($search === '') {
            return [];
        }
        $needle = mb_strtolower($search, 'UTF-8');
        $matched = [];
        foreach ($this->labels as $key => $label) {
            if (!str_starts_with($key, 'admin.leads.service.')) {
                continue;
            }
            if (str_contains(mb_strtolower($label, 'UTF-8'), $needle)) {
                $matched[] = substr($key, strlen('admin.leads.service.'));
            }
        }

        return $matched;
    }

    private function detailLabel(Lead $lead, string $field, string $prefix): string
    {
        $value = $lead->details[$field] ?? null;
        if (!is_string($value) || $value === '') {
            return '';
        }

        return $this->labels[$prefix . $value] ?? '';
    }

    private function label(string $prefix, string $code): string
    {
        return $this->labels[$prefix . $code] ?? $code;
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
