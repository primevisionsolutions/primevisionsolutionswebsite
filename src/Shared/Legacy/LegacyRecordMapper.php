<?php

declare(strict_types=1);

namespace App\Shared\Legacy;

/**
 * Convertit et valide les candidatures et abonnés newsletter repris de l'ancienne base, et délègue les demandes.
 */
final class LegacyRecordMapper
{
    private const int PENDING_TTL_SECONDS = 604800;

    private readonly LegacyLeadMapper $leadMapper;

    private readonly int $nowTimestamp;

    public function __construct(?LegacyLeadMapper $leadMapper = null, ?int $nowTimestamp = null)
    {
        $this->leadMapper = $leadMapper ?? new LegacyLeadMapper();
        $this->nowTimestamp = $nowTimestamp ?? time();
    }

    /**
     * @param array<string, mixed> $row
     * @param array<string, true> $usedReferences
     * @param array<int, true> $usedLegacyIds
     * @return array{ok: true, data: array<string, mixed>}|array{ok: false, reason: string}
     */
    public function mapLead(array $row, array &$usedReferences, array &$usedLegacyIds): array
    {
        return $this->leadMapper->map($row, $usedReferences, $usedLegacyIds);
    }

    /**
     * @param array<string, mixed> $row
     * @param array<string, string> $existingCvsByRef
     * @param array<string, int> $offerIdsBySlug
     * @return array{ok: true, data: array<string, mixed>, legacy_cv: string, target_cv: string}|array{ok: false, reason: string, legacy_cv?: string, target_cv?: string}
     */
    public function mapApplication(array $row, array &$existingCvsByRef, array $offerIdsBySlug): array
    {
        $createdAt = LegacyLeadMapper::normalizeDateTime($row['created_at'] ?? null) ?? '1970-01-01 00:00:00';
        $legacyId = (int) ($row['id'] ?? 0);
        $rawRef = strtoupper(trim((string) ($row['reference'] ?? '')));
        $reference = $rawRef !== '' ? mb_substr($rawRef, 0, 32, 'UTF-8') : LegacyLeadMapper::deterministicRef('CAND', $createdAt, $legacyId);
        $legacyCv = basename(str_replace('\\', '/', trim((string) ($row['cv_stored_name'] ?? ''))));

        if (isset($existingCvsByRef[$reference])) {
            return [
                'ok' => false,
                'reason' => 'déjà importée',
                'legacy_cv' => $legacyCv,
                'target_cv' => $existingCvsByRef[$reference],
            ];
        }

        $firstName = mb_substr(trim((string) ($row['first_name'] ?? '')), 0, 100, 'UTF-8');
        $lastName = mb_substr(trim((string) ($row['last_name'] ?? '')), 0, 100, 'UTF-8');
        $email = mb_substr(trim((string) ($row['email'] ?? '')), 0, 254, 'UTF-8');
        $phone = mb_substr(trim((string) ($row['phone'] ?? '')), 0, 40, 'UTF-8');
        $offerTitle = mb_substr(trim((string) ($row['offer_title'] ?? '')), 0, 190, 'UTF-8');

        if ($firstName === '' || $lastName === '' || $phone === '' || $offerTitle === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return ['ok' => false, 'reason' => 'champs obligatoires manquants ou e-mail invalide'];
        }

        $origCv = mb_substr(trim((string) ($row['cv_original_name'] ?? 'cv.pdf')), 0, 255, 'UTF-8');
        $targetCv = $this->normalizeCvStoredName($legacyCv, $origCv, $createdAt, $reference);
        $existingCvsByRef[$reference] = $targetCv;

        return [
            'ok' => true,
            'legacy_cv' => $legacyCv,
            'target_cv' => $targetCv,
            'data' => $this->buildApplicationPayload($row, $reference, $offerTitle, $firstName, $lastName, $email, $phone, $origCv, $targetCv, $createdAt, $offerIdsBySlug),
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @param array<string, true> $usedEmails
     * @param array<string, true> $usedHashes
     * @return array{ok: true, data: array<string, mixed>}|array{ok: false, reason: string}
     */
    public function mapSubscriber(array $row, array &$usedEmails, array &$usedHashes): array
    {
        $email = mb_strtolower(trim((string) ($row['email'] ?? '')), 'UTF-8');
        if ($email === '' || mb_strlen($email, 'UTF-8') > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return ['ok' => false, 'reason' => 'adresse e-mail invalide'];
        }
        if (isset($usedEmails[$email])) {
            return ['ok' => false, 'reason' => 'déjà importée'];
        }

        $status = trim((string) ($row['status'] ?? ''));
        if (!in_array($status, ['pending', 'confirmed', 'unsubscribed'], true)) {
            return ['ok' => false, 'reason' => 'statut inconnu'];
        }

        $confirmedAt = LegacyLeadMapper::normalizeDateTime($row['confirmed_at'] ?? null);
        $consentAt = LegacyLeadMapper::normalizeDateTime($row['consent_at'] ?? null) ?? $confirmedAt;
        if ($consentAt === null) {
            return ['ok' => false, 'reason' => 'sans date de consentement'];
        }

        $createdAt = LegacyLeadMapper::normalizeDateTime($row['created_at'] ?? null) ?? $consentAt;
        $lastSentAt = LegacyLeadMapper::normalizeDateTime($row['last_sent_at'] ?? null);
        if ($status === 'pending' && $this->isPendingExpired($lastSentAt ?? $createdAt)) {
            return ['ok' => false, 'reason' => 'inscription en attente expirée (> 7 jours)'];
        }

        $rawToken = strtolower(trim((string) ($row['token'] ?? '')));
        $hash = preg_match('/^[a-f0-9]{48}$/D', $rawToken) === 1 ? hash('sha256', $rawToken) : null;
        if ($hash !== null && isset($usedHashes[$hash])) {
            $hash = null;
        }
        if ($hash !== null) {
            $usedHashes[$hash] = true;
        }
        $usedEmails[$email] = true;
        $source = trim((string) ($row['source'] ?? ''));

        return [
            'ok' => true,
            'data' => [
                'email' => $email,
                'token_hash' => $hash,
                'status' => $status,
                'source' => $source !== '' ? mb_substr($source, 0, 80, 'UTF-8') : 'ancien-site',
                'consent_at' => $consentAt,
                'confirmed_at' => $confirmedAt,
                'unsubscribed_at' => LegacyLeadMapper::normalizeDateTime($row['unsubscribed_at'] ?? null),
                'last_sent_at' => $lastSentAt,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ],
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @param array<string, int> $offerIdsBySlug
     * @return array<string, mixed>
     */
    private function buildApplicationPayload(
        array $row,
        string $reference,
        string $offerTitle,
        string $firstName,
        string $lastName,
        string $email,
        string $phone,
        string $origCv,
        string $targetCv,
        string $createdAt,
        array $offerIdsBySlug,
    ): array {
        $slug = trim((string) ($row['offer_slug'] ?? ''));
        $offerRef = trim((string) ($row['offer_ref'] ?? ''));
        $civility = trim((string) ($row['civility'] ?? ''));
        $message = trim((string) ($row['message'] ?? ''));
        $notes = trim((string) ($row['internal_notes'] ?? ''));

        return [
            'reference' => $reference,
            'offer_id' => $slug !== '' && isset($offerIdsBySlug[$slug]) ? $offerIdsBySlug[$slug] : null,
            'offer_title' => $offerTitle,
            'offer_ref' => $offerRef !== '' ? mb_substr($offerRef, 0, 80, 'UTF-8') : null,
            'civility' => $civility !== '' ? mb_substr($civility, 0, 20, 'UTF-8') : null,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email,
            'phone' => $phone,
            'message' => $message !== '' ? $message : null,
            'cv_stored_name' => $targetCv,
            'cv_original_name' => $origCv !== '' ? $origCv : 'cv.pdf',
            'cv_mime' => mb_substr(trim((string) ($row['cv_mime'] ?? 'application/pdf')) ?: 'application/pdf', 0, 120, 'UTF-8'),
            'cv_size' => max(0, (int) ($row['cv_size'] ?? 0)),
            'status' => $this->mapApplicationStatus((string) ($row['status'] ?? 'new')),
            'internal_notes' => $notes !== '' ? $notes : null,
            'admin_mail_sent' => ((int) ($row['admin_mail_sent'] ?? 0)) === 1 ? 1 : 0,
            'candidate_mail_sent' => ((int) ($row['candidate_mail_sent'] ?? 0)) === 1 ? 1 : 0,
            'consent_at' => LegacyLeadMapper::normalizeDateTime($row['consent_at'] ?? null) ?? $createdAt,
            'created_at' => $createdAt,
            'updated_at' => LegacyLeadMapper::normalizeDateTime($row['updated_at'] ?? null) ?? $createdAt,
        ];
    }

    private function mapApplicationStatus(string $legacyStatus): string
    {
        return match (trim($legacyStatus)) {
            'new' => 'new',
            'shortlisted' => 'to_call',
            'interview' => 'interview',
            'offer', 'hired' => 'accepted',
            'rejected', 'spam' => 'rejected',
            default => 'new',
        };
    }

    private function normalizeCvStoredName(string $legacyCv, string $origCv, string $createdAt, string $reference): string
    {
        if (preg_match('/\Acv-\d{8}-[0-9a-f]{24}\.(pdf|doc|docx)\z/', $legacyCv) === 1) {
            return $legacyCv;
        }
        $ext = strtolower(pathinfo($legacyCv !== '' ? $legacyCv : $origCv, PATHINFO_EXTENSION));
        $ext = in_array($ext, ['pdf', 'doc', 'docx'], true) ? $ext : 'pdf';
        $ymd = preg_replace('/\D/', '', substr($createdAt, 0, 10)) ?: '19700101';
        $ymd = strlen($ymd) === 8 ? $ymd : '19700101';

        return sprintf('cv-%s-%s.%s', $ymd, substr(hash('sha256', 'legacy-cv-' . $reference), 0, 24), $ext);
    }

    private function isPendingExpired(string $referenceUtc): bool
    {
        $ts = strtotime($referenceUtc . ' UTC');

        return $ts !== false && ($this->nowTimestamp - $ts) > self::PENDING_TTL_SECONDS;
    }
}
