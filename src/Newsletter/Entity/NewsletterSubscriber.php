<?php

declare(strict_types=1);

namespace App\Newsletter\Entity;

use App\Newsletter\Enum\SubscriberStatus;

/**
 * Représente une inscription à la newsletter dans la table newsletter_subscriber.
 */
class NewsletterSubscriber
{
    public function __construct(
        public readonly int $id,
        public readonly string $email,
        public readonly ?string $tokenHash,
        public readonly SubscriberStatus $status,
        public readonly string $source,
        public readonly ?string $consentAt,
        public readonly ?string $confirmedAt,
        public readonly ?string $unsubscribedAt,
        public readonly ?string $lastSentAt,
        public readonly string $createdAt,
        public readonly string $updatedAt,
    ) {
    }
}
