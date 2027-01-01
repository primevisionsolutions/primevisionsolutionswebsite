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
use App\Shared\Http\RequestInput;
use App\Shared\Text\AdminTranslations;
use App\Shared\Text\ParisDate;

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
        private readonly RequestInput $input,
        private readonly ParisDate $parisDate,
        private readonly AdminTranslations $translations,
    ) {
    }

    public function index(Request $request): Response
    {
        $status = SubscriberStatus::tryFrom($this->input->queryString($request, 'status'));
        $search = trim($this->input->queryString($request, 'q'));
        $totalFiltered = $this->subscriberRepository->countFiltered($status, $search);
        $totalPages = max(1, (int) ceil($totalFiltered / NewsletterSubscriberRepository::PER_PAGE));
        $page = min(max(1, $this->input->queryInt($request, 'page', 1)), $totalPages);

        $html = $this->views->create($request)->render('admin/newsletter/index', [
            'subscribers' => $this->subscriberRepository->findPaginated($status, $search, $page),
            'statusFilter' => $status !== null ? $status->value : '',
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
        $rows = [];
        foreach ($this->subscriberRepository->findConfirmedForExport() as $subscriber) {
            $rows[] = [
                $subscriber->email,
                $subscriber->confirmedAt !== null ? $this->parisDate->toDateTime($subscriber->confirmedAt) : '',
                $this->translations->get('admin.newsletter.source.' . $subscriber->source, [], $subscriber->source),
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
            'confirmDelete' => $canDelete && $this->input->queryString($request, 'supprimer') === '1',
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
        $action = $this->input->postString($request, 'action');

        if ($action === 'unsubscribe') {
            return $this->handleUnsubscribe($subscriber);
        }
        if ($action === 'resubscribe') {
            return $this->handleResubscribe($subscriber);
        }
        if ($action === 'delete') {
            return $this->handleDelete($subscriber);
        }

        return Response::text('Action invalide.', 400);
    }

    private function handleUnsubscribe(NewsletterSubscriber $subscriber): Response
    {
        if ($subscriber->status !== SubscriberStatus::Unsubscribed) {
            $this->subscriberRepository->markUnsubscribed($subscriber->id);
            $this->activityLogger->log('newsletter.unsubscribed', (string) $subscriber->id);
            $this->session->flash('admin_toast', 'admin.newsletter.toast.unsubscribed');
        }

        return new RedirectResponse('/admin/newsletter/' . $subscriber->id);
    }

    private function handleResubscribe(NewsletterSubscriber $subscriber): Response
    {
        if ($subscriber->status === SubscriberStatus::Confirmed) {
            $this->session->flash('admin_toast', 'admin.newsletter.error.already_confirmed');

            return new RedirectResponse('/admin/newsletter/' . $subscriber->id);
        }

        if ($subscriber->lastSentAt !== null) {
            $lastSent = strtotime($subscriber->lastSentAt . ' UTC');
            if ($lastSent !== false && (time() - $lastSent) < self::RESEND_COOLDOWN_SECONDS) {
                $this->session->flash('admin_toast', 'admin.newsletter.error.cooldown');

                return new RedirectResponse('/admin/newsletter/' . $subscriber->id);
            }
        }

        $rawToken = bin2hex(random_bytes(24));
        $this->subscriberRepository->markPendingResubscribe($subscriber->id, hash('sha256', $rawToken));

        if ($this->newsletterMailer->sendConfirmation($subscriber->id, $subscriber->email, $rawToken)) {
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
