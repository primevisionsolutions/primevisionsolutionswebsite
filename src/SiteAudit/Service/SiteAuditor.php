<?php

declare(strict_types=1);

namespace App\SiteAudit\Service;

use App\Content\Contract\ContentReaderInterface;
use App\SiteAudit\Contract\AuditCheckInterface;
use App\SiteAudit\Contract\AuditPillar;
use App\SiteAudit\Contract\PageSnapshot;
use App\SiteAudit\Dto\AuditedCheck;
use App\SiteAudit\Dto\AuditReport;
use App\SiteAudit\Http\UrlNormalizer;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Orchestre la lecture d'une page, l'évaluation des 24 critères et la mise en cache du rapport.
 */
final class SiteAuditor
{
    /**
     * @param list<AuditCheckInterface> $checks
     */
    public function __construct(
        private readonly UrlNormalizer $normalizer,
        private readonly PageProbe $probe,
        private readonly ReportCache $cache,
        private readonly ContentReaderInterface $content,
        private readonly array $checks,
    ) {
    }

    public function audit(string $rawUrl, string $locale): AuditReport
    {
        $target = $this->normalizer->normalize($rawUrl);
        $cached = $this->cache->get($target['url'], $locale);
        if ($cached !== null) {
            return $cached;
        }

        $snapshot = $this->probe->probe($rawUrl);
        $report = $this->buildReport($snapshot, $locale);
        $this->cache->put($target['url'], $locale, $report);

        return $report;
    }

    private function buildReport(PageSnapshot $snapshot, string $locale): AuditReport
    {
        $auditedChecks = [];
        $pillarTotals = [];
        $pillarMax = [];
        $totalScore = 0;

        foreach (AuditPillar::cases() as $pillar) {
            $pillarTotals[$pillar->value] = 0;
            $pillarMax[$pillar->value] = 0;
        }

        foreach ($this->checks as $check) {
            $result = $check->evaluate($snapshot);
            $max = $check->maxPoints();
            $points = max(0, min($max, $result->points));
            $pillarCode = $check->pillar()->value;

            $pillarTotals[$pillarCode] += $points;
            $pillarMax[$pillarCode] += $max;
            $totalScore += $points;

            $auditedChecks[] = new AuditedCheck(
                code: $check->code(),
                pillar: $pillarCode,
                points: $points,
                max: $max,
                value: $this->formatValue($result->valueKey, $result->valueParams, $locale),
            );
        }

        $domains = [];
        foreach (AuditPillar::cases() as $pillar) {
            $code = $pillar->value;
            $domains[] = [
                'code' => $code,
                'label' => $this->content->text('audit.rapport.domaine_' . $code, $locale),
                'points' => $pillarTotals[$code],
                'max' => $pillarMax[$code],
            ];
        }

        $host = strtolower((string) parse_url($snapshot->url, PHP_URL_HOST));
        $nowUtc = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('c');

        return new AuditReport(
            version: AuditReport::VERSION,
            url: $snapshot->url,
            host: $host,
            auditedAt: $nowUtc,
            score: min(100, $totalScore),
            domains: $domains,
            checks: $auditedChecks,
        );
    }

    /**
     * @param array<string, scalar|null> $params
     */
    private function formatValue(string $key, array $params, string $locale): string
    {
        if ($key === 'secondes' && strtolower(trim($locale)) === 'en' && isset($params['n'])) {
            $params['n'] = str_replace(',', '.', (string) $params['n']);
        }
        $template = $this->content->text('audit.valeurs.' . $key, $locale);
        foreach ($params as $name => $value) {
            $template = str_replace('{' . $name . '}', (string) $value, $template);
        }

        return $template;
    }
}
