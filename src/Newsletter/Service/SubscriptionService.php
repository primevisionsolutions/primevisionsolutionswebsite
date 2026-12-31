<?php

declare(strict_types=1);

namespace App\Newsletter\Service;

use App\Newsletter\Enum\SubscriberStatus;
use App\Newsletter\Repository\NewsletterSubscriberRepository;

/**
 * Enregistre ou relance une inscription newsletter en double confirmation sans révéler l'existence de l'adresse.
 */
final class SubscriptionService
{
    private const int RESEND_COOLDOWN_SECONDS = 600;

    public function __construct(
        private readonly NewsletterSubscriberRepository $repository,
        private readonly NewsletterMailer $mailer,
    ) {
    }

    public function subscribe(string $rawEmail, string $source = 'pied-de-page'): void
    {
        $this->repository->purgeExpiredPending();

        $email = mb_strtolower(trim($rawEmail), 'UTF-8');
        $existing = $this->repository->findByEmail($email);

        if ($existing !== null && $existing->status === SubscriberStatus::Confirmed) {
            return;
        }

        if ($existing !== null && $this->isInCooldown($existing->lastSentAt)) {
            return;
        }

        $rawToken = bin2hex(random_bytes(24));
        $tokenHash = hash('sha256', $rawToken);

        if ($existing !== null) {
            $this->repository->markPendingResubscribe($existing->id, $tokenHash);
            $subscriberId = $existing->id;
        } else {
            $subscriberId = $this->repository->insertPending($email, $tokenHash, $source);
        }

        if ($this->mailer->sendConfirmation($subscriberId, $email, $rawToken)) {
            $this->repository->markSentNow($subscriberId);
        } else {
            $this->repository->clearLastSent($subscriberId);
        }
    }

    private function isInCooldown(?string $lastSentAt): bool
    {
        if ($lastSentAt === null || $lastSentAt === '') {
            return false;
        }
        $timestamp = strtotime($lastSentAt . ' UTC');

        return $timestamp !== false && (time() - $timestamp) < self::RESEND_COOLDOWN_SECONDS;
    }
}
