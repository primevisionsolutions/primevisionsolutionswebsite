<?php

declare(strict_types=1);

namespace App\Content\Service;

use App\Catalog\Contract\PriceProviderInterface;
use App\Settings\Contract\SettingsInterface;
use App\Settings\Enum\SettingKey;
use InvalidArgumentException;
use RuntimeException;

/**
 * Remplace les repères [prix:…] et [contact:…] dans les textes et refuse tout repère inconnu.
 */
final class TokenReplacer
{
    private const string NBSP = "\u{00A0}";

    private const string PATTERN = '/\[(prix|contact):([a-z0-9-]+(?:\.[a-z0-9-]+)?)\]/';

    public function __construct(
        private readonly PriceProviderInterface $prices,
        private readonly SettingsInterface $settings,
    ) {
    }

    public function replace(string $text): string
    {
        if (!str_contains($text, '[')) {
            return $text;
        }

        return (string) preg_replace_callback(
            self::PATTERN,
            fn (array $matches): string => $this->resolve($matches[1], $matches[2]),
            $text,
        );
    }

    public function assertKnownTokens(string $text): void
    {
        if (!str_contains($text, '[')) {
            return;
        }

        if (preg_match_all(self::PATTERN, $text, $matches, PREG_SET_ORDER) === false) {
            return;
        }

        foreach ($matches as $match) {
            try {
                $this->resolve($match[1], $match[2]);
            } catch (RuntimeException) {
                throw new InvalidArgumentException(sprintf('Repère inconnu : %s', $match[0]));
            }
        }
    }

    private function resolve(string $kind, string $target): string
    {
        if ($kind === 'contact') {
            return match ($target) {
                'telephone' => (string) $this->settings->get(SettingKey::ContactPhone),
                'email' => (string) $this->settings->get(SettingKey::ContactEmail),
                default => throw new RuntimeException(sprintf('Repère contact inconnu : %s', $target)),
            };
        }

        if (str_contains($target, '.')) {
            [$service, $plan] = explode('.', $target, 2);
            $price = $this->prices->planPrice($service, $plan);
        } else {
            $price = $this->prices->startingPrice($target);
        }

        return number_format($price, 0, ',', self::NBSP) . self::NBSP . '€';
    }
}
