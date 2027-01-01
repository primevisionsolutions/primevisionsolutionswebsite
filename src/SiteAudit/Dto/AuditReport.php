<?php

declare(strict_types=1);

namespace App\SiteAudit\Dto;

/**
 * Rapport complet et signable d'une analyse de site web.
 */
final readonly class AuditReport
{
    public const int VERSION = 1;

    /**
     * @param list<array{code: string, label: string, points: int, max: int}> $domains
     * @param list<AuditedCheck> $checks
     */
    public function __construct(
        public int $version,
        public string $url,
        public string $host,
        public string $auditedAt,
        public int $score,
        public array $domains,
        public array $checks,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'version' => $this->version,
            'url' => $this->url,
            'host' => $this->host,
            'audited_at' => $this->auditedAt,
            'score' => $this->score,
            'domains' => $this->domains,
            'checks' => array_map(static fn (AuditedCheck $c): array => $c->toArray(), $this->checks),
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): ?self
    {
        if (
            (int) ($data['version'] ?? 0) !== self::VERSION
            || !is_string($data['url'] ?? null)
            || !is_string($data['host'] ?? null)
            || !is_string($data['audited_at'] ?? null)
            || !is_int($data['score'] ?? null)
            || !is_array($data['domains'] ?? null)
            || !is_array($data['checks'] ?? null)
        ) {
            return null;
        }

        $domains = [];
        foreach ($data['domains'] as $domain) {
            if (
                !is_array($domain)
                || !is_string($domain['code'] ?? null)
                || !is_string($domain['label'] ?? null)
                || !is_int($domain['points'] ?? null)
                || !is_int($domain['max'] ?? null)
            ) {
                return null;
            }
            $domains[] = [
                'code' => $domain['code'],
                'label' => $domain['label'],
                'points' => $domain['points'],
                'max' => $domain['max'],
            ];
        }

        $checks = [];
        foreach ($data['checks'] as $check) {
            if (
                !is_array($check)
                || !is_string($check['code'] ?? null)
                || !is_string($check['pillar'] ?? null)
                || !is_int($check['points'] ?? null)
                || !is_int($check['max'] ?? null)
                || !is_string($check['value'] ?? null)
            ) {
                return null;
            }
            $checks[] = new AuditedCheck(
                code: $check['code'],
                pillar: $check['pillar'],
                points: $check['points'],
                max: $check['max'],
                value: $check['value'],
            );
        }

        return new self(
            version: self::VERSION,
            url: $data['url'],
            host: $data['host'],
            auditedAt: $data['audited_at'],
            score: $data['score'],
            domains: $domains,
            checks: $checks,
        );
    }
}
