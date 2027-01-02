<?php

declare(strict_types=1);

namespace App\Shared\Repository;

use App\Core\Database\Database;

/**
 * Lit l'état d'idempotence de la nouvelle base et insère en transaction les données reprises de l'ancien site.
 *
 * @phpstan-type TargetState array{
 *     lead_references: array<string, true>,
 *     lead_legacy_ids: array<int, true>,
 *     application_cvs_by_ref: array<string, string>,
 *     offer_ids_by_slug: array<string, int>,
 *     subscriber_emails: array<string, true>,
 *     subscriber_hashes: array<string, true>
 * }
 */
final class LegacyTargetRepository
{
    public function __construct(
        private readonly Database $database,
    ) {
    }

    /**
     * @return TargetState
     */
    public function loadState(): array
    {
        $leads = $this->loadLeadsState();
        $subscribers = $this->loadSubscribersState();

        return [
            'lead_references' => $leads['references'],
            'lead_legacy_ids' => $leads['legacy_ids'],
            'application_cvs_by_ref' => $this->loadApplicationRefs(),
            'offer_ids_by_slug' => $this->loadOfferIdsBySlug(),
            'subscriber_emails' => $subscribers['emails'],
            'subscriber_hashes' => $subscribers['hashes'],
        ];
    }

    /**
     * @param list<array<string, mixed>> $leads
     * @param list<array<string, mixed>> $applications
     * @param list<array<string, mixed>> $subscribers
     */
    public function insertBatch(array $leads, array $applications, array $subscribers): void
    {
        $this->database->transaction(function () use ($leads, $applications, $subscribers): void {
            foreach ($leads as $lead) {
                $this->insertLead($lead);
            }
            foreach ($applications as $application) {
                $this->insertApplication($application);
            }
            foreach ($subscribers as $subscriber) {
                $this->insertSubscriber($subscriber);
            }
        });
    }

    /**
     * @return array{references: array<string, true>, legacy_ids: array<int, true>}
     */
    private function loadLeadsState(): array
    {
        $references = [];
        $legacyIds = [];
        foreach ($this->database->fetchAll('SELECT reference, details FROM `lead`') as $row) {
            $ref = (string) ($row['reference'] ?? '');
            if ($ref !== '') {
                $references[$ref] = true;
            }
            $decoded = json_decode((string) ($row['details'] ?? '{}'), true);
            if (is_array($decoded) && isset($decoded['legacy_id']) && is_numeric($decoded['legacy_id'])) {
                $legacyIds[(int) $decoded['legacy_id']] = true;
            }
        }

        return ['references' => $references, 'legacy_ids' => $legacyIds];
    }

    /**
     * @return array<string, string>
     */
    private function loadApplicationRefs(): array
    {
        $map = [];
        foreach ($this->database->fetchAll('SELECT reference, cv_stored_name FROM job_application') as $row) {
            $ref = (string) ($row['reference'] ?? '');
            if ($ref !== '') {
                $map[$ref] = (string) ($row['cv_stored_name'] ?? '');
            }
        }

        return $map;
    }

    /**
     * @return array<string, int>
     */
    private function loadOfferIdsBySlug(): array
    {
        $map = [];
        foreach ($this->database->fetchAll('SELECT id, slug FROM job_offer') as $row) {
            $slug = (string) ($row['slug'] ?? '');
            if ($slug !== '') {
                $map[$slug] = (int) $row['id'];
            }
        }

        return $map;
    }

    /**
     * @return array{emails: array<string, true>, hashes: array<string, true>}
     */
    private function loadSubscribersState(): array
    {
        $emails = [];
        $hashes = [];
        foreach ($this->database->fetchAll('SELECT email, token_hash FROM newsletter_subscriber') as $row) {
            $email = mb_strtolower(trim((string) ($row['email'] ?? '')), 'UTF-8');
            if ($email !== '') {
                $emails[$email] = true;
            }
            $hash = (string) ($row['token_hash'] ?? '');
            if ($hash !== '') {
                $hashes[$hash] = true;
            }
        }

        return ['emails' => $emails, 'hashes' => $hashes];
    }

    /**
     * @param array<string, mixed> $lead
     */
    private function insertLead(array $lead): void
    {
        $this->database->execute(
            'INSERT INTO `lead`
             (reference, source, service_code, name, email, phone, company, message, details, status, internal_notes, mail_sent, consent_at, locale, created_at, updated_at)
             VALUES (:reference, :source, :service_code, :name, :email, :phone, :company, :message, :details, :status, :internal_notes, :mail_sent, :consent_at, :locale, :created_at, :updated_at)',
            $lead,
        );
    }

    /**
     * @param array<string, mixed> $application
     */
    private function insertApplication(array $application): void
    {
        $this->database->execute(
            'INSERT INTO job_application
             (reference, offer_id, offer_title, offer_ref, civility, first_name, last_name, email, phone, message, cv_stored_name, cv_original_name, cv_mime, cv_size, status, internal_notes, admin_mail_sent, candidate_mail_sent, consent_at, created_at, updated_at)
             VALUES (:reference, :offer_id, :offer_title, :offer_ref, :civility, :first_name, :last_name, :email, :phone, :message, :cv_stored_name, :cv_original_name, :cv_mime, :cv_size, :status, :internal_notes, :admin_mail_sent, :candidate_mail_sent, :consent_at, :created_at, :updated_at)',
            $application,
        );
    }

    /**
     * @param array<string, mixed> $subscriber
     */
    private function insertSubscriber(array $subscriber): void
    {
        $this->database->execute(
            'INSERT INTO newsletter_subscriber
             (email, token_hash, status, source, consent_at, confirmed_at, unsubscribed_at, last_sent_at, created_at, updated_at)
             VALUES (:email, :token_hash, :status, :source, :consent_at, :confirmed_at, :unsubscribed_at, :last_sent_at, :created_at, :updated_at)',
            $subscriber,
        );
    }
}
