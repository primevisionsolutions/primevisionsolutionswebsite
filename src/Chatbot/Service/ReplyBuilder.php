<?php

declare(strict_types=1);

namespace App\Chatbot\Service;

use App\Catalog\Contract\PlanDirectoryInterface;
use App\Catalog\Contract\ServicePageInterface;
use App\Catalog\Dto\PlanView;
use App\Chatbot\Contract\ChatReply;
use App\Content\Contract\ContentReaderInterface;

/**
 * Habille une réponse de cartes de prix et de boutons tirés du catalogue et des adresses du site, jamais du modèle.
 */
final class ReplyBuilder
{
    public function __construct(
        private readonly ContentReaderInterface $content,
        private readonly PlanDirectoryInterface $plans,
        private readonly ServicePageInterface $servicePages,
    ) {
    }

    /** @return array{label: string, url: string} */
    public function quoteButton(string $locale): array
    {
        return ['label' => $this->content->text('chatbot.boutons.devis', $locale), 'url' => ''];
    }

    /** Réponse de secours : « je ne trouve pas », indisponibilité ou limite atteinte. */
    public function fallback(string $message, string $locale, bool $form = false): ChatReply
    {
        $links = [$this->quoteButton($locale)];
        $services = $this->content->section('chatbot', 'boutons', $locale)['services'] ?? null;
        if (is_array($services) && trim((string) ($services['label'] ?? '')) !== '' && trim((string) ($services['url'] ?? '')) !== '') {
            $links[] = ['label' => (string) $services['label'], 'url' => (string) $services['url']];
        }

        return new ChatReply($this->content->text('chatbot.messages.' . $message, $locale), links: $links, form: $form);
    }

    /**
     * @param list<array{title: string, url: string, body: string}> $passages
     */
    public function answer(string $text, string $locale, array $passages, bool $withPrices): ChatReply
    {
        $all = $this->plans->groupedByService($locale);
        foreach ($passages as $passage) {
            foreach ($all as $serviceCode => $plans) {
                $url = '/' . ($this->servicePages->findByCode($serviceCode)['slug'] ?? '');
                if ($passage['url'] !== $url) {
                    continue;
                }
                $label = match ($serviceCode) {
                    'shop' => 'boutique',
                    'maint' => 'maintenance',
                    default => 'formules',
                };

                return new ChatReply(
                    $text,
                    $withPrices ? $this->cards($plans, $locale) : [],
                    [['label' => $this->content->text("chatbot.boutons.$label", $locale), 'url' => $url], $this->quoteButton($locale)],
                );
            }
        }

        return new ChatReply($text, links: [$this->quoteButton($locale)]);
    }

    /**
     * @param list<PlanView> $plans
     * @return list<array{name: string, price: string}>
     */
    private function cards(array $plans, string $locale): array
    {
        $taxes = $this->content->text('chatbot.boutons.ht', $locale);
        $monthly = $this->content->text('chatbot.boutons.par_mois', $locale);

        return array_map(static fn (PlanView $plan): array => [
            'name' => $plan->name,
            'price' => trim($plan->formattedPrice . ' ' . $taxes . ($plan->isMonthly ? ' ' . $monthly : '')),
        ], $plans);
    }

    /** Fiche courte des services et des prix, jointe à chaque question envoyée à l'IA. */
    public function priceSheet(string $locale): string
    {
        $taxes = $this->content->text('chatbot.boutons.ht', $locale);
        $monthly = $this->content->text('chatbot.boutons.par_mois', $locale);
        $lines = [];
        foreach ($this->plans->groupedByService($locale) as $serviceCode => $plans) {
            $url = $this->servicePages->findByCode($serviceCode)['slug'] ?? $serviceCode;
            $entries = array_map(
                static fn (PlanView $plan): string => trim($plan->name . ' ' . $plan->formattedPrice . ' ' . $taxes . ($plan->isMonthly ? ' ' . $monthly : '')),
                $plans,
            );
            $lines[] = $url . ' : ' . implode(' ; ', $entries);
        }

        return implode("\n", $lines);
    }
}
