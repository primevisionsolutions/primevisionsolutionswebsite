<?php

declare(strict_types=1);

namespace App\Newsletter\Service;

use App\Newsletter\Entity\NewsletterSubscriber;
use App\Newsletter\Enum\SubscriberStatus;
use App\Newsletter\Repository\NewsletterSubscriberRepository;

/**
 * Vérifie le jeton d'un lien de newsletter, puis confirme ou retire l'inscription.
 */
final class SubscriptionLinkService
{
    private const string TOKEN_PATTERN = '/^[a-f0-9]{48}$/D';

    public function __construct(
        private readonly NewsletterSubscriberRepository $repository,
    ) {
    }

    public function isUsable(string $rawToken): bool
    {
        return $this->findSubscriber($rawToken) !== null;
    }

    /**
     * Un second clic sur un lien déjà confirmé réussit sans rien changer.
     */
    public function confirm(string $rawToken): bool
    {
        $subscriber = $this->findSubscriber($rawToken);
        if ($subscriber === null) {
            return false;
        }
        if ($subscriber->status === SubscriberStatus::Pending) {
            $this->repository->markConfirmed($subscriber->id);
        }

        return true;
    }

    public function unsubscribe(string $rawToken): bool
    {
        $subscriber = $this->findSubscriber($rawToken);
        if ($subscriber === null) {
            return false;
        }
        $this->repository->markUnsubscribed($subscriber->id);

        return true;
    }

    private function findSubscriber(string $rawToken): ?NewsletterSubscriber
    {
        return preg_match(self::TOKEN_PATTERN, $rawToken) === 1
            ? $this->repository->findByTokenHash(hash('sha256', $rawToken))
            : null;
    }
}
