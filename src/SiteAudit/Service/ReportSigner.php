<?php

declare(strict_types=1);

namespace App\SiteAudit\Service;

use App\Core\Config\Config;
use App\Core\Log\Logger;
use App\SiteAudit\Dto\AuditReport;
use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;
use Throwable;

/**
 * Signe et vérifie les rapports d'audit en HMAC-SHA-256 à partir de la clé keys.audit_signing.
 */
final class ReportSigner
{
    public const int MAX_PAYLOAD_BYTES = 65536;
    public const int MAX_AGE_SECONDS = 86400;

    public function __construct(
        private readonly Config $config,
        private readonly Logger $logger,
    ) {
    }

    /**
     * @return array{json: string, signature: string}
     */
    public function sign(AuditReport $report): array
    {
        $secret = $this->requireSecret();
        $json = json_encode($report->toArray(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        if (strlen($json) > self::MAX_PAYLOAD_BYTES) {
            throw new RuntimeException('Rapport d’audit trop volumineux.');
        }

        return [
            'json' => $json,
            'signature' => hash_hmac('sha256', $json, $secret),
        ];
    }

    public function verify(string $json, string $signature): ?AuditReport
    {
        if ($json === '' || $signature === '' || strlen($json) > self::MAX_PAYLOAD_BYTES) {
            return null;
        }

        $secret = $this->secret();
        if ($secret === '') {
            $this->logger->error('Clé de signature d’audit absente lors de la vérification.');

            return null;
        }

        $expected = hash_hmac('sha256', $json, $secret);
        if (!hash_equals($expected, strtolower(trim($signature)))) {
            return null;
        }

        try {
            $data = json_decode($json, true, 16, JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            return null;
        }

        if (!is_array($data)) {
            return null;
        }

        $report = AuditReport::fromArray($data);
        if ($report === null || $this->isExpired($report->auditedAt)) {
            return null;
        }

        return $report;
    }

    private function requireSecret(): string
    {
        $secret = $this->secret();
        if ($secret === '') {
            $this->logger->error('Clé keys.audit_signing absente : impossible de signer un rapport d’audit.');
            throw new RuntimeException('Clé de signature d’audit absente.');
        }

        return $secret;
    }

    private function secret(): string
    {
        $keys = $this->config->array('keys');

        return trim((string) ($keys['audit_signing'] ?? ''));
    }

    private function isExpired(string $auditedAtUtc): bool
    {
        try {
            $date = new DateTimeImmutable($auditedAtUtc, new DateTimeZone('UTC'));
        } catch (Throwable) {
            return true;
        }

        $age = time() - $date->getTimestamp();

        return $age < -300 || $age > self::MAX_AGE_SECONDS;
    }
}
