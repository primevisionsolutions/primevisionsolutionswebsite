<?php

declare(strict_types=1);

namespace App\Leads;

use App\Http\Response;
use App\Http\Session\Session;
use App\Support\Lang;
use DateTimeImmutable;

/**
 * Contexte d'un envoi de lead : langue, horodatage, session et fabrication des réponses JSON.
 */
final class LeadContext
{
    /**
     * @param list<int> $recentSubmissions horodatages des envois de cette session dans la fenêtre courante
     */
    public function __construct(
        public readonly Lang $lang,
        public readonly DateTimeImmutable $now,
        public readonly string $recipient,
        private readonly Session $session,
        private readonly LeadPolicy $policy,
        private readonly array $recentSubmissions,
    ) {
    }

    public function t(string $fr, string $en, string $it): string
    {
        return $this->lang->pick($fr, $en, $it);
    }

    /**
     * @param array<string, mixed> $data
     */
    public function reply(int $status, array $data): Response
    {
        return LeadController::jsonResponse($status, $data);
    }

    /** Erreur de validation sur un champ précis (HTTP 422). */
    public function invalid(string $field, string $fr, string $en, string $it): Response
    {
        return $this->reply(422, ['ok' => false, 'field' => $field, 'message' => $this->t($fr, $en, $it)]);
    }

    /**
     * Enregistre l'envoi dans l'historique de session (limitation) et, si demandé, renouvelle le jeton CSRF.
     *
     * @return string|null nouveau jeton CSRF lorsqu'il a été renouvelé
     */
    public function recordSubmission(bool $rotateCsrf): ?string
    {
        $this->session->set($this->policy->historyKey, [...$this->recentSubmissions, $this->now->getTimestamp()]);
        if (!$rotateCsrf) {
            return null;
        }
        $token = bin2hex(random_bytes(32));
        $this->session->set($this->policy->csrfKey, $token);

        return $token;
    }
}
