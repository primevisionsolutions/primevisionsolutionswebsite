<?php

declare(strict_types=1);

namespace App\Newsletter\Controller\Admin;

use App\Account\Contract\CurrentAccountInterface;
use App\Activity\Contract\ActivityLoggerInterface;
use App\Core\Http\HttpException;
use App\Core\Http\RedirectResponse;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Security\AccountRole;
use App\Core\Session\Session;
use App\Core\View\ViewFactory;
use App\Newsletter\Entity\NewsletterSubscriber;
use App\Newsletter\Enum\SubscriberStatus;
use App\Newsletter\Repository\NewsletterSubscriberRepository;
use App\Newsletter\Service\NewsletterMailer;
use App\Shared\Export\CsvExporter;

/**
 * Gère la liste, la fiche, la désinscription, le renvoi de confirmation et l'export CSV de la newsletter.
 */
final class SubscriberController
{
    private const int RESEND_COOLDOWN_SECONDS = 600;

    public function __construct(
        private readonly NewsletterSubscriberRepository $subscriberRepository,
        private readonly NewsletterMailer $newsletterMailer,
        private readonly CsvExporter $csvExporter,
        private readonly CurrentAccountInterface $currentAccount,
        private readonly ActivityLoggerInterface $activityLogger,
        private readonly ViewFactory $views,
        private readonly Session $session,
    ) {
    }

    public function index(Request $request): Response
    {
        $statusRaw = (string) $request->query('status', '');
        $status = SubscriberStatus::tryFrom($statusRaw);
        $search = trim((string) $request->query('q', ''));

        $totalFiltered = $this->subscriberRepository->countFiltered($status, $search);
        $totalPages = max(1, (int) ceil($totalFiltered / NewsletterSubscriberRepository::PER_PAGE));
        $page = min(max(1, (int) $request->query('page', 1)), $totalPages);
        $subscribers = $this->subscriberRepository->findPaginated($status, $search, $page);

        $html = $this->views->create($request)->render('admin/newsletter/index', [
            'subscribers' => $subscribers,
            'statusFilter' => $status?->value ?? '',
            'search' => $search,
            'page' => $page,
            'totalPages' => $totalPages,
            'totalFiltered' => $totalFiltered,
            'statuses' => SubscriberStatus::cases(),
            'toast' => $this->session->consumeFlash('admin_toast'),
        ]);

        return Response::html($html);
    }

    public function export(Request $request): Response
    {
        $subscribers = $this->subscriberRepository->findConfirmedForExport();
        $rows = [];
        foreach ($subscribers as $subscriber) {
            $rows[] = [
                $subscriber->email,
                $subscriber->confirmedAt ?? '',
                $subscriber->source,
            ];
        }

        $this->activityLogger->log('newsletter.export', 'csv', ['count' => count($rows)]);

        return $this->csvExporter->toResponse(
            'newsletter-abonnes-' . gmdate('Y-m-d') . '.csv',
            ['email', 'confirme_le', 'source'],
            $rows,
        );
    }

    /**
     * @param array<string, string> $params
     */
    public function showEdit(Request $request, array $params): Response
    {
        $subscriber = $this->requireSubscriber((int) ($params['id'] ?? 0));
        $actor = $this->currentAccount->account();
        $canDelete = $actor !== null && $actor->role->includes(AccountRole::Admin);

        $html = $this->views->create($request)->render('admin/newsletter/edit', [
            'subscriber' => $subscriber,
            'canDelete' => $canDelete,
            'confirmDelete' => $canDelete && (string) $request->query('supprimer', '') === '1',
            'toast' => $this->session->consumeFlash('admin_toast'),
        ]);

        return Response::html($html);
    }

    /**
     * @param array<string, string> $params
     */
    public function update(Request $request, array $params): Response
    {
        $subscriber = $this->requireSubscriber((int) ($params['id'] ?? 0));
        $action = (string) $request->post('action', '');

        if ($action === 'unsubscribe') {
            $this->subscriberRepository->markUnsubscribed($subscriber->id);
            $this->activityLogger->log('newsletter.unsubscribed', (string) $subscriber->id);
            $this->session->flash('admin_toast', 'admin.newsletter.toast.unsubscribed');

            return new RedirectResponse('/admin/newsletter/' . $subscriber->id);
        }

        if ($action === 'resubscribe') {
            return $this->handleResubscribe($subscriber);
        }

        if ($action === 'delete') {
            return $this->handleDelete($subscriber);
        }

        return new RedirectResponse('/admin/newsletter/' . $subscriber->id);
    }

    private function handleResubscribe(NewsletterSubscriber $subscriber): Response
    {
        if ($subscriber->lastSentAt !== null) {
            $lastSent = strtotime($subscriber->lastSentAt . ' UTC');
            if ($lastSent !== false && (time() - $lastSent) < self::RESEND_COOLDOWN_SECONDS) {
                $this->session->flash('admin_toast', 'admin.newsletter.error.cooldown');

                return new RedirectResponse('/admin/newsletter/' . $subscriber->id);
            }
        }

        $rawToken = bin2hex(random_bytes(24));
        $tokenHash = hash('sha256', $rawToken);
        $this->subscriberRepository->markPendingResubscribe($subscriber->id, $tokenHash);

        $sent = $this->newsletterMailer->sendConfirmation($subscriber->id, $subscriber->email, $rawToken);
        if ($sent) {
            $this->subscriberRepository->markSentNow($subscriber->id);
            $this->activityLogger->log('newsletter.resubscribe_sent', (string) $subscriber->id);
            $this->session->flash('admin_toast', 'admin.newsletter.toast.resubscribe_sent');
        } else {
            $this->subscriberRepository->clearLastSent($subscriber->id);
            $this->activityLogger->log('newsletter.resubscribe_failed', (string) $subscriber->id);
            $this->session->flash('admin_toast', 'admin.newsletter.error.mail_failed');
        }

        return new RedirectResponse('/admin/newsletter/' . $subscriber->id);
    }

    private function handleDelete(NewsletterSubscriber $subscriber): Response
    {
        $actor = $this->currentAccount->account();
        if ($actor === null || !$actor->role->includes(AccountRole::Admin)) {
            throw new HttpException(403, 'Accès refusé.');
        }

        $this->subscriberRepository->delete($subscriber->id);
        $this->activityLogger->log('newsletter.deleted', (string) $subscriber->id);
        $this->session->flash('admin_toast', 'admin.newsletter.toast.deleted');

        return new RedirectResponse('/admin/newsletter');
    }

    private function requireSubscriber(int $id): NewsletterSubscriber
    {
        $subscriber = $id > 0 ? $this->subscriberRepository->findById($id) : null;
        if ($subscriber === null) {
            throw new HttpException(404, 'Abonné introuvable.');
        }

        return $subscriber;
    }
}
