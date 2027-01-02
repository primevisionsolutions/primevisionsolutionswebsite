<?php

declare(strict_types=1);

namespace App\Catalog\Service;

use App\Catalog\Contract\PlanDirectoryInterface;
use App\Catalog\Contract\ServicePageInterface;
use App\Catalog\Dto\PlanView;
use App\Chatbot\Contract\KnowledgeSourceInterface;
use App\Chatbot\Dto\KnowledgeDocument;
use App\Content\Contract\ContentReaderInterface;

/**
 * Confie au chatbot les formules et les prix publiés de chaque service.
 */
final class PlanKnowledgeSource implements KnowledgeSourceInterface
{
    public function __construct(
        private readonly PlanDirectoryInterface $plans,
        private readonly ServicePageInterface $servicePages,
        private readonly ContentReaderInterface $content,
    ) {
    }

    public function documents(string $locale): iterable
    {
        $isEn = strtolower(trim($locale)) === 'en';
        $pattern = $isEn ? '%s, %s plan: %s excl. VAT%s. Timeline: %s. %s' : '%s, formule %s : %s HT%s. Délai : %s. %s';
        $monthly = $isEn ? ' per month' : ' par mois';
        $names = $this->serviceNames($locale);
        foreach ($this->plans->groupedByService($locale) as $serviceCode => $plans) {
            $slug = $this->servicePages->findByCode($serviceCode)['slug'] ?? '';
            $url = '/' . ltrim($slug, '/');
            $name = $names[$url] ?? $serviceCode;
            $lines = array_map(static fn (PlanView $plan): string => sprintf(
                $pattern,
                $name,
                $plan->name,
                $plan->formattedPrice,
                $plan->isMonthly ? $monthly : '',
                $plan->delay,
                implode(', ', $plan->features),
            ), $plans);

            yield new KnowledgeDocument('plan', $serviceCode, $name, $url, implode("\n", $lines));
        }
    }

    /** @return array<string, string> adresse de la page => nom du service dans le menu */
    private function serviceNames(string $locale): array
    {
        $names = [];
        foreach (['col_1_liens', 'col_2_liens', 'col_3_liens'] as $column) {
            foreach ($this->content->items('commun.menus_services.' . $column, $locale) as $item) {
                $link = $item['lien'] ?? null;
                if (is_array($link) && is_string($link['url'] ?? null) && is_string($link['label'] ?? null)) {
                    $names[$link['url']] = $link['label'];
                }
            }
        }

        return $names;
    }
}
