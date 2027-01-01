<?php

declare(strict_types=1);

namespace App\SiteAudit\Service;

use App\Content\Contract\ContentReaderInterface;
use App\Core\Http\Request;
use App\Core\View\ViewFactory;
use App\Settings\Contract\SettingsInterface;
use App\Settings\Enum\SettingKey;
use App\Shared\Text\ParisDate;
use App\SiteAudit\Dto\AuditedCheck;
use App\SiteAudit\Dto\AuditReport;
use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * Génère le rapport PDF d'un audit signé via Dompdf, sans accès réseau et avec polices locales.
 */
final class AuditPdf
{
    public function __construct(
        private readonly ViewFactory $views,
        private readonly ContentReaderInterface $content,
        private readonly SettingsInterface $settings,
        private readonly ParisDate $dates,
        private readonly string $templatesDir,
        private readonly string $fontCacheDir,
    ) {
    }

    /**
     * @return array{filename: string, bytes: string}
     */
    public function generate(AuditReport $report, string $locale): array
    {
        if (!is_dir($this->fontCacheDir)) {
            mkdir($this->fontCacheDir, 0750, true);
        }

        $pdfTemplatesDir = rtrim($this->templatesDir, '/\\') . '/pdf';
        $metaMap = $this->pointMetaMap($locale);
        $priorities = $this->buildPriorities($report->checks, $metaMap);
        $grouped = $this->groupByDomain($report, $metaMap);

        $html = $this->views->create(new Request('GET', '/audit-pdf'))->render('pdf/audit', [
            'report' => $report,
            'dateLabel' => $this->dates->toFrenchDate($report->auditedAt),
            'fontDir' => $pdfTemplatesDir . '/fonts',
            'titleSheet' => $this->content->text('audit.apercu.fe_titre', $locale),
            'outOfLabel' => $this->content->text('audit.hero.goutte_sur', $locale),
            'prioritiesTitle' => $this->content->text('audit.apercu.fe_priorites', $locale),
            'noUrgentLabel' => $this->content->text('audit.rapport.aucun_urgent', $locale),
            'pointsTitle' => $this->content->text('audit.pdf.titre_points', $locale),
            'closingNote' => $this->content->text('audit.pdf.mention_fin', $locale),
            'priorities' => $priorities,
            'grouped' => $grouped,
            'brandName' => (string) $this->settings->get(SettingKey::SiteName),
            'phone' => (string) $this->settings->get(SettingKey::ContactPhone),
            'email' => (string) $this->settings->get(SettingKey::ContactEmail),
            'street' => (string) $this->settings->get(SettingKey::ContactStreet),
            'city' => (string) $this->settings->get(SettingKey::ContactCity),
        ]);

        $options = new Options();
        $options->setIsRemoteEnabled(false);
        $options->setIsPhpEnabled(false);
        $options->setChroot([$pdfTemplatesDir]);
        $options->setFontDir($this->fontCacheDir);
        $options->setFontCache($this->fontCacheDir);
        $options->setDefaultFont('Outfit');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return [
            'filename' => $this->buildFilename($report),
            'bytes' => $dompdf->output(),
        ];
    }

    /**
     * @return array<string, array{name: string, advice: string, action: string}>
     */
    private function pointMetaMap(string $locale): array
    {
        $map = [];
        foreach ($this->content->items('audit.points.liste', $locale) as $item) {
            $code = (string) ($item['code'] ?? '');
            if ($code !== '') {
                $map[$code] = [
                    'name' => (string) ($item['nom'] ?? $code),
                    'advice' => (string) ($item['conseil'] ?? ''),
                    'action' => (string) ($item['action'] ?? ($item['nom'] ?? $code)),
                ];
            }
        }

        return $map;
    }

    /**
     * @param list<AuditedCheck> $checks
     * @param array<string, array{name: string, advice: string, action: string}> $metaMap
     * @return list<array{label: string, gain: int}>
     */
    private function buildPriorities(array $checks, array $metaMap): array
    {
        $ranked = [];
        foreach ($checks as $index => $check) {
            $gain = $check->max - $check->points;
            if ($gain <= 0) {
                continue;
            }
            $ranked[] = [
                'index' => $index,
                'gain' => $gain,
                'label' => $metaMap[$check->code]['action'] ?? $check->code,
            ];
        }

        usort($ranked, static fn (array $a, array $b): int => ($b['gain'] <=> $a['gain']) ?: ($a['index'] <=> $b['index']));

        return array_map(
            static fn (array $item): array => ['label' => $item['label'], 'gain' => $item['gain']],
            array_slice($ranked, 0, 3),
        );
    }

    /**
     * @param array<string, array{name: string, advice: string, action: string}> $metaMap
     * @return list<array{label: string, points: int, max: int, checks: list<array{name: string, value: string, points: int, max: int, advice: string}>}>
     */
    private function groupByDomain(AuditReport $report, array $metaMap): array
    {
        $byPillar = [];
        foreach ($report->checks as $check) {
            $meta = $metaMap[$check->code] ?? ['name' => $check->code, 'advice' => '', 'action' => $check->code];
            $byPillar[$check->pillar][] = [
                'name' => $meta['name'],
                'value' => $check->value,
                'points' => $check->points,
                'max' => $check->max,
                'advice' => $check->points < $check->max ? $meta['advice'] : '',
            ];
        }

        $grouped = [];
        foreach ($report->domains as $domain) {
            $grouped[] = [
                'label' => $domain['label'],
                'points' => $domain['points'],
                'max' => $domain['max'],
                'checks' => $byPillar[$domain['code']] ?? [],
            ];
        }

        return $grouped;
    }

    private function buildFilename(AuditReport $report): string
    {
        $safeHost = strtolower((string) preg_replace('/[^a-z0-9.\-]/i', '-', $report->host));
        $safeHost = trim((string) preg_replace('/-+/', '-', $safeHost), '.-');
        if ($safeHost === '') {
            $safeHost = 'site';
        }
        $date = $this->dates->toIsoDate($report->auditedAt);
        if ($date === '') {
            $date = gmdate('Y-m-d');
        }

        return 'audit-' . substr($safeHost, 0, 80) . '-' . $date . '.pdf';
    }
}
