<?php

declare(strict_types=1);

namespace App\Catalog\View;

use App\Catalog\Contract\PriceProviderInterface;
use App\Core\View\ViewHelperInterface;
use App\Localization\Contract\LocaleProviderInterface;
use App\Shared\Text\MoneyFormatter;
use Closure;

/**
 * Expose les fonctions de vue plan_price et starting_price formatées selon la langue.
 */
final class PriceHelper implements ViewHelperInterface
{
    public function __construct(
        private readonly PriceProviderInterface $prices,
        private readonly ?LocaleProviderInterface $locales = null,
    ) {
    }

    /**
     * @return array<string, Closure>
     */
    public function functions(): array
    {
        return [
            'plan_price' => fn (string $serviceCode, string $planCode): string => $this->format(
                $this->prices->planPrice($serviceCode, $planCode),
                $this->locales?->current() ?? 'fr',
            ),
            'starting_price' => fn (string $serviceCode): string => $this->format(
                $this->prices->startingPrice($serviceCode),
                $this->locales?->current() ?? 'fr',
            ),
        ];
    }

    public function format(int $amount, string $locale = 'fr'): string
    {
        return MoneyFormatter::euro($amount, $locale);
    }
}
