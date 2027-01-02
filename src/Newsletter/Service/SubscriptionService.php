<?php

declare(strict_types=1);

namespace App\Newsletter\Service;

use App\Newsletter\Enum\SubscriberStatus;
use App\Newsletter\Repository\NewsletterSubscriberRepository;
use PDOException;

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

    public function subscribe(string $rawEmail, string $source = 'pied-de-page', string $locale = 'fr'): void
    {
        $this->repository->purgeExpiredPending();

        $email = mb_strtolower(trim($rawEmail), 'UTF-8');
        $existing = $this->repository->findByEmail($email);

        if ($existing !== null) {
            $this->resubscribeExisting($existing->id, $existing->status, $existing->lastSentAt, $email, $locale);

            return;
        }

        $rawToken = bin2hex(random_bytes(24));
        $tokenHash = hash('sha256', $rawToken);

        try {
            $subscriberId = $this->repository->insertPending($email, $tokenHash, $source);
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() !== '23000') {
                throw $exception;
            }
            $concurrent = $this->repository->findByEmail($email);
            if ($concurrent !== null) {
                $this->resubscribeExisting($concurrent->id, $concurrent->status, $concurrent->lastSentAt, $email, $locale);
            }

            return;
        }

        $this->sendAndTrack($subscriberId, $email, $rawToken, $locale);
    }

    private function resubscribeExisting(int $id, SubscriberStatus $status, ?string $lastSentAt, string $email, string $locale = 'fr'): void
    {
        if ($status === SubscriberStatus::Confirmed || $this->isInCooldown($lastSentAt)) {
            return;
        }

        $rawToken = bin2hex(random_bytes(24));
        $this->repository->markPendingResubscribe($id, hash('sha256', $rawToken));
        $this->sendAndTrack($id, $email, $rawToken, $locale);
    }

    private function sendAndTrack(int $subscriberId, string $email, string $rawToken, string $locale = 'fr'): void
    {
        if ($this->mailer->sendConfirmation($subscriberId, $email, $rawToken, $locale)) {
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
