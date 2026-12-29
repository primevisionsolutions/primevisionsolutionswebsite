<?php

declare(strict_types=1);

namespace App\Catalog\View;

use App\Catalog\Contract\PriceProviderInterface;
use App\Core\View\ViewHelperInterface;
use Closure;

/**
 * Expose les fonctions de vue plan_price et starting_price au format français avec espaces insécables.
 */
final class PriceHelper implements ViewHelperInterface
{
    private const string NBSP = "\u{00A0}";

    public function __construct(
        private readonly PriceProviderInterface $prices,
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
            ),
            'starting_price' => fn (string $serviceCode): string => $this->format(
                $this->prices->startingPrice($serviceCode),
            ),
        ];
    }

    public function format(int $amount): string
    {
        return number_format($amount, 0, ',', self::NBSP) . self::NBSP . '€';
    }
}
