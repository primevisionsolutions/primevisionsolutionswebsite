<?php

declare(strict_types=1);

namespace App\Leads;

use Closure;
use PDO;

/**
 * Persistance des demandes de contact.
 */
final class ContactRequestRepository
{
    /**
     * @param Closure(): bool $isConfigured indique si une base de données est configurée
     * @param Closure(): PDO  $connection   fournit la connexion (créée à la demande)
     */
    public function __construct(
        private readonly Closure $isConfigured,
        private readonly Closure $connection,
    ) {
    }

    public function isAvailable(): bool
    {
        return ($this->isConfigured)();
    }

    /**
     * Enregistre la demande avec la date de consentement. CURRENT_TIMESTAMP est compris par MySQL et SQLite.
     *
     * @throws \PDOException si l'écriture échoue
     */
    public function save(ContactRequest $request): void
    {
        $statement = ($this->connection)()->prepare(
            'INSERT INTO contact_requests (name, email, phone, company, subject, message, service_code, status, consent_at)
             VALUES (:name, :email, :phone, :company, :subject, :message, :service, :status, CURRENT_TIMESTAMP)',
        );
        $statement->execute([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'company' => $request->company,
            'subject' => $request->subject,
            'message' => $request->message,
            'service' => $request->serviceCode,
            'status' => $request->status,
        ]);
    }
}
