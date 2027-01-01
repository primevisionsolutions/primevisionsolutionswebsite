<?php

declare(strict_types=1);

namespace App\SiteAudit\Service;

use App\Content\Contract\ContentReaderInterface;
use App\Content\Contract\TokenReplacerInterface;
use App\Core\Config\Config;
use App\SiteAudit\Contract\AuditCheckInterface;
use App\SiteAudit\Contract\AuditPillar;

/**
 * Prépare les données d'affichage initial, de simulation et de référencement de /audit-gratuit.
 */
final class AuditPageData
{
    /** @param list<AuditCheckInterface> $checks */
    public function __construct(
        private readonly ContentReaderInterface $content,
        private readonly TokenReplacerInterface $tokens,
        private readonly Config $config,
        private readonly array $checks,
    ) {
    }

    /** @return array<string, mixed> */
    public function build(string $locale, string $prefillUrl): array
    {
        $points = $this->buildPoints($locale);
        $pillars = $this->buildPillars($points, $locale);
        $faq = $this->content->items('audit.faq.questions', $locale);

        return [
            'prefillUrl' => $prefillUrl,
            'points' => $points,
            'vitrine' => $this->buildExampleSummary($points),
            'pillars' => $pillars,
            'cards' => $this->buildNextCards($locale),
            'faq' => $faq,
            'relectureSteps' => $this->content->items('audit.relecture.etapes', $locale),
            'tierItems' => $this->content->items('audit.paliers.items', $locale),
            'links' => $this->content->items('audit.suite.liens', $locale),
            'clientPayload' => $this->buildClientPayload($points, $pillars, $locale),
            'structuredData' => $this->buildStructuredData($faq, $locale),
        ];
    }

    /** @return list<array<string, mixed>> */
    private function buildPoints(string $locale): array
    {
        $byCode = [];
        foreach ($this->content->items('audit.points.liste', $locale) as $item) {
            $code = (string) ($item['code'] ?? '');
            if ($code !== '') {
                $byCode[$code] = $item;
            }
        }

        $points = [];
        foreach ($this->checks as $index => $check) {
            $code = $check->code();
            $meta = $byCode[$code] ?? [];
            $max = $check->maxPoints();
            $points[] = [
                'index' => $index,
                'code' => $code,
                'pillar' => $check->pillar()->value,
                'max' => $max,
                'name' => (string) ($meta['nom'] ?? $code),
                'advice' => (string) ($meta['conseil'] ?? ''),
                'action' => (string) ($meta['action'] ?? ($meta['nom'] ?? $code)),
                'fixedReal' => (string) ($meta['corrige_reel'] ?? ''),
                'fixedExample' => (string) ($meta['corrige_exemple'] ?? ''),
                'examples' => [
                    ['val' => (string) ($meta['vitrine_val'] ?? ''), 'pts' => max(0, min($max, (int) ($meta['vitrine_pts'] ?? 0)))],
                    ['val' => (string) ($meta['boutique_val'] ?? ''), 'pts' => max(0, min($max, (int) ($meta['boutique_pts'] ?? 0)))],
                ],
            ];
        }

        return $points;
    }

    /**
     * @param list<array<string, mixed>> $points
     * @return array{total: int, counts: array{0: int, 1: int, 2: int}, priorityIndices: list<int>, priorityTotal: int, priorityMax: int}
     */
    private function buildExampleSummary(array $points): array
    {
        $total = 0;
        $counts = [0, 0, 0];
        $ranked = [];

        foreach ($points as $point) {
            $pts = (int) $point['examples'][0]['pts'];
            $max = (int) $point['max'];
            $total += $pts;
            $counts[$pts === $max ? 0 : ($pts > 0 ? 1 : 2)]++;
            $ranked[] = ['idx' => (int) $point['index'], 'gap' => $max - $pts];
        }

        usort($ranked, static fn (array $a, array $b): int => ($b['gap'] <=> $a['gap']) ?: ($a['idx'] <=> $b['idx']));
        $priorityIndices = array_map(static fn (array $r): int => $r['idx'], array_slice($ranked, 0, 6));
        $priorityTotal = 0;
        $priorityMax = 0;
        foreach ($priorityIndices as $idx) {
            $priorityTotal += (int) $points[$idx]['examples'][0]['pts'];
            $priorityMax += (int) $points[$idx]['max'];
        }

        return compact('total', 'counts', 'priorityIndices', 'priorityTotal', 'priorityMax');
    }

    /**
     * @param list<array<string, mixed>> $points
     * @return list<array{code: string, label: string, points: int, max: int, percent: int}>
     */
    private function buildPillars(array $points, string $locale): array
    {
        $result = [];
        foreach (AuditPillar::cases() as $pillar) {
            $pts = 0;
            $max = 0;
            foreach ($points as $point) {
                if ($point['pillar'] === $pillar->value) {
                    $pts += (int) $point['examples'][0]['pts'];
                    $max += (int) $point['max'];
                }
            }
            $result[] = [
                'code' => $pillar->value,
                'label' => $this->content->text('audit.rapport.domaine_' . $pillar->value, $locale),
                'points' => $pts,
                'max' => $max,
                'percent' => $max > 0 ? (int) round(($pts / $max) * 100) : 0,
            ];
        }

        return $result;
    }

    /** @return list<array{price: string, title: string, text: string, url: string, featured: bool}> */
    private function buildNextCards(string $locale): array
    {
        $cards = [];
        foreach ($this->content->items('audit.suite.cartes', $locale) as $index => $item) {
            $link = is_array($item['lien'] ?? null) ? $item['lien'] : [];
            $cards[] = [
                'price' => $this->tokens->replace((string) ($item['prix'] ?? '')),
                'title' => (string) ($item['titre'] ?? ''),
                'text' => (string) ($item['texte'] ?? ''),
                'url' => (string) ($link['url'] ?? '/tarifs'),
                'featured' => $index === 1,
            ];
        }

        return $cards;
    }

    /**
     * @param list<array<string, mixed>> $points
     * @param list<array<string, mixed>> $pillars
     * @return array<string, mixed>
     */
    private function buildClientPayload(array $points, array $pillars, string $locale): array
    {
        $t = fn (string $key): string => $this->content->text($key, $locale);

        return [
            'points' => $points,
            'pillars' => array_map(static fn (array $p): array => ['code' => $p['code'], 'label' => $p['label']], $pillars),
            'labels' => [
                'outOf' => $t('audit.hero.goutte_sur'),
                'initialCount' => $t('audit.hero.goutte_chiffre'),
                'initialSub' => $t('audit.hero.goutte_legende'),
                'reading' => $t('audit.hero.statut_lecture'),
                'done' => $t('formulaires.confirmations.audit_termine'),
                'pdfDone' => $t('formulaires.confirmations.pdf_telecharge'),
                'errorNetwork' => $t('formulaires.erreurs.echec_envoi'),
                'errorSession' => $t('formulaires.erreurs.session_expiree'),
                'introExample' => $t('audit.rapport.intro_exemple'),
                'introReal' => $t('audit.rapport.intro_reel'),
                'noteExample' => $t('audit.rapport.note_exemple'),
                'noteReal' => $t('audit.rapport.note_reel'),
                'pdfExample' => $t('audit.rapport.lien_pdf_exemple'),
                'pdfReal' => $t('audit.rapport.lien_pdf_reel'),
                'noUrgent' => $t('audit.rapport.aucun_urgent'),
                'pointOne' => $t('audit.rapport.point_singulier'),
                'pointMany' => $t('audit.rapport.points_pluriel'),
                'verdicts' => [
                    'high' => ['title' => $t('audit.rapport.verdict_haut_titre'), 'text' => $t('audit.rapport.verdict_haut_texte')],
                    'mid' => ['title' => $t('audit.rapport.verdict_moyen_titre'), 'text' => $t('audit.rapport.verdict_moyen_texte')],
                    'low' => ['title' => $t('audit.rapport.verdict_bas_titre'), 'text' => $t('audit.rapport.verdict_bas_texte')],
                ],
            ],
        ];
    }

    /**
     * @param list<array<string, mixed>> $faq
     * @return list<array<string, mixed>>
     */
    private function buildStructuredData(array $faq, string $locale): array
    {
        $base = rtrim($this->config->string('url', 'http://localhost'), '/');
        $data = [
            [
                '@context' => 'https://schema.org',
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => $this->content->text('audit.seo.fil_accueil', $locale), 'item' => $base . '/'],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => $this->content->text('audit.seo.fil_ariane', $locale), 'item' => $base . '/audit-gratuit'],
                ],
            ],
            [
                '@context' => 'https://schema.org',
                '@type' => 'WebApplication',
                'name' => $this->content->text('audit.seo.app_nom', $locale),
                'url' => $base . '/audit-gratuit',
                'applicationCategory' => 'UtilityApplication',
                'operatingSystem' => 'All',
                'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'EUR'],
            ],
        ];

        if ($faq !== []) {
            $entities = array_map(
                static fn (array $item): array => [
                    '@type' => 'Question',
                    'name' => (string) ($item['question'] ?? ''),
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => (string) ($item['reponse'] ?? '')],
                ],
                $faq,
            );
            $data[] = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $entities];
        }

        return $data;
    }
}
