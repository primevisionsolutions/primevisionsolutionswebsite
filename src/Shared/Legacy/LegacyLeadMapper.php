<?php

declare(strict_types=1);

namespace App\Shared\Legacy;

/**
 * Convertit une demande de l'ancienne table contact_requests vers la nouvelle table lead.
 */
final class LegacyLeadMapper
{
    /** @var list<string> */
    private const array ALLOWED_SERVICES = ['web', 'shop', 'app', 'mobile', 'ai', 'data', 'ux', 'maint', 'autre'];

    /** @var list<string> */
    private const array ALLOWED_STATUSES = ['new', 'in_progress', 'quote_sent', 'won', 'lost', 'closed', 'spam'];

    /**
     * @param array<string, mixed> $row
     * @param array<string, true> $usedReferences
     * @param array<int, true> $usedLegacyIds
     * @return array{ok: true, data: array<string, mixed>}|array{ok: false, reason: string}
     */
    public function map(array $row, array &$usedReferences, array &$usedLegacyIds): array
    {
        $legacyId = (int) ($row['id'] ?? 0);
        if ($legacyId <= 0) {
            return ['ok' => false, 'reason' => 'identifiant invalide'];
        }
        if (isset($usedLegacyIds[$legacyId])) {
            return ['ok' => false, 'reason' => 'déjà importée'];
        }

        $name = mb_substr(trim((string) ($row['name'] ?? '')), 0, 190, 'UTF-8');
        $email = mb_substr(trim((string) ($row['email'] ?? '')), 0, 254, 'UTF-8');
        if ($name === '' || $email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return ['ok' => false, 'reason' => 'nom ou e-mail invalide'];
        }

        $subject = trim((string) ($row['subject'] ?? ''));
        $message = trim((string) ($row['message'] ?? ''));
        $message = $message !== '' ? $message : $subject;
        if ($message === '') {
            return ['ok' => false, 'reason' => 'message vide'];
        }

        $createdAt = self::normalizeDateTime($row['created_at'] ?? null) ?? '1970-01-01 00:00:00';
        [$source, $embeddedRef] = $this->detectSourceAndRef($subject, $message);
        $reference = $this->allocateReference($source, $embeddedRef, $createdAt, $legacyId, $usedReferences);
        $usedLegacyIds[$legacyId] = true;

        return ['ok' => true, 'data' => $this->buildPayload($row, $legacyId, $reference, $source, $name, $email, $subject, $message, $createdAt)];
    }

    public static function normalizeDateTime(mixed $raw): ?string
    {
        if (!is_string($raw)) {
            return null;
        }
        $trimmed = trim($raw);
        if ($trimmed === '' || str_starts_with($trimmed, '0000-00-00')) {
            return null;
        }

        return preg_match('/^\d{4}-\d{2}-\d{2}$/D', $trimmed) === 1 ? $trimmed . ' 00:00:00' : $trimmed;
    }

    public static function deterministicRef(string $prefix, string $createdAt, int $legacyId, int $attempt = 0): string
    {
        $ymd = preg_replace('/\D/', '', substr($createdAt, 0, 10)) ?: '19700101';
        $ymd = strlen($ymd) === 8 ? $ymd : '19700101';
        $suffix = strtoupper(substr(hash('sha256', sprintf('legacy-%s-%d-%d', $prefix, $legacyId, $attempt)), 0, 4));

        return sprintf('%s-%s-%s', $prefix, $ymd, $suffix);
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function buildPayload(
        array $row,
        int $legacyId,
        string $reference,
        string $source,
        string $name,
        string $email,
        string $subject,
        string $message,
        string $createdAt,
    ): array {
        $rawService = trim((string) ($row['service_code'] ?? ''));
        $rawStatus = trim((string) ($row['status'] ?? 'new'));
        $phone = trim((string) ($row['phone'] ?? ''));
        $company = trim((string) ($row['company'] ?? ''));
        $notes = trim((string) ($row['internal_notes'] ?? ''));

        return [
            'reference' => $reference,
            'source' => $source,
            'service_code' => in_array($rawService, self::ALLOWED_SERVICES, true) ? $rawService : null,
            'name' => $name,
            'email' => $email,
            'phone' => $phone !== '' ? mb_substr($phone, 0, 40, 'UTF-8') : null,
            'company' => $company !== '' ? mb_substr($company, 0, 190, 'UTF-8') : null,
            'message' => $message,
            'details' => $this->encodeDetails($legacyId, $subject, $message),
            'status' => in_array($rawStatus, self::ALLOWED_STATUSES, true) ? $rawStatus : 'new',
            'internal_notes' => $notes !== '' ? $notes : null,
            'mail_sent' => 0,
            'consent_at' => self::normalizeDateTime($row['consent_at'] ?? null) ?? $createdAt,
            'locale' => 'fr',
            'created_at' => $createdAt,
            'updated_at' => self::normalizeDateTime($row['updated_at'] ?? null) ?? $createdAt,
        ];
    }

    /**
     * @return array{0: string, 1: ?string}
     */
    private function detectSourceAndRef(string $subject, string $message): array
    {
        $haystack = $subject . "\n" . $message;
        $patterns = [
            '/\b(EST-\d{8}-[A-Z0-9]{4})\b/' => 'estimate',
            '/\b(AUD-\d{8}-[A-Z0-9]{4})\b/' => 'audit',
            '/\b(STY-\d{8}-[A-Z0-9]{4})\b/' => 'style_config',
            '/\b(MOB-\d{8}-[A-Z0-9]{4})\b/' => 'mobile_sim',
            '/\b(IA-\d{8}-[A-Z0-9]{4})\b/' => 'demo_ia',
        ];
        foreach ($patterns as $regex => $source) {
            if (preg_match($regex, $haystack, $m) === 1) {
                return [$source, $m[1]];
            }
        }
        $prefixes = [
            'Audit Web' => 'audit',
            'Estimation simulateur' => 'estimate',
            'Configurateur de Style' => 'style_config',
            'Simulateur App Mobile' => 'mobile_sim',
            'Démo Chatbot Métier' => 'demo_ia',
            'Rendez-vous demandé :' => 'chatbot',
        ];
        foreach ($prefixes as $start => $source) {
            if (str_starts_with($subject, $start)) {
                return [$source, null];
            }
        }
        if (str_contains($haystack, 'via l’assistant') || str_contains($haystack, "via l'assistant")) {
            return ['chatbot', null];
        }

        return ['contact', null];
    }

    /**
     * @param array<string, true> $usedReferences
     */
    private function allocateReference(string $source, ?string $embeddedRef, string $createdAt, int $legacyId, array &$usedReferences): string
    {
        if ($embeddedRef !== null && !isset($usedReferences[$embeddedRef])) {
            $usedReferences[$embeddedRef] = true;

            return $embeddedRef;
        }
        $prefix = match ($source) {
            'estimate' => 'EST',
            'audit' => 'AUD',
            'style_config' => 'STY',
            'mobile_sim' => 'MOB',
            'demo_ia' => 'IA',
            default => 'DEV',
        };
        $attempt = 0;
        do {
            $candidate = self::deterministicRef($prefix, $createdAt, $legacyId, $attempt++);
        } while (isset($usedReferences[$candidate]));
        $usedReferences[$candidate] = true;

        return $candidate;
    }

    private function encodeDetails(int $legacyId, string $subject, string $message): string
    {
        $details = ['legacy_id' => $legacyId];
        if ($subject !== '') {
            $details['legacy_subject'] = mb_substr($subject, 0, 255, 'UTF-8');
        }
        if (preg_match('/^Site actuel\s*:\s*(\S+)/mu', $message, $mSite) === 1) {
            $details['site'] = mb_substr($mSite[1], 0, 200, 'UTF-8');
        }
        if (preg_match('/^Offre qui m[’\']intéresse\s*:\s*(.+)$/mu', $message, $mOffer) === 1) {
            $details['offre'] = mb_substr(trim($mOffer[1]), 0, 60, 'UTF-8');
        }

        return (string) json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }
}
