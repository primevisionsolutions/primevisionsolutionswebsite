<?php

declare(strict_types=1);

namespace App\Content\Service;

use App\Catalog\Contract\PriceProviderInterface;
use App\Content\Contract\TokenReplacerInterface;
use App\Content\Contract\TokenValidatorInterface;
use App\Core\Log\Logger;
use App\Localization\Contract\LocaleProviderInterface;
use App\Settings\Contract\SettingsInterface;
use App\Settings\Enum\SettingKey;
use App\Shared\Text\MoneyFormatter;
use InvalidArgumentException;
use RuntimeException;

/**
 * Remplace les repères [prix:…] et [contact:…] dans les textes et refuse tout repère inconnu.
 */
final class TokenReplacer implements TokenReplacerInterface, TokenValidatorInterface
{
    private const string BROAD_PATTERN = '/\[[^\[\]:\s]+:[^\[\]]+\]/u';

    private const string VALID_TARGET = '/^[a-z0-9-]+(?:\.[a-z0-9-]+)?$/';

    public function __construct(
        private readonly PriceProviderInterface $prices,
        private readonly SettingsInterface $settings,
        private readonly Logger $logger,
        private readonly string $env = 'production',
        private readonly ?LocaleProviderInterface $locales = null,
    ) {
    }

    public function replace(string $text): string
    {
        if (!str_contains($text, '[')) {
            return $text;
        }

        return (string) preg_replace_callback(
            self::BROAD_PATTERN,
            fn (array $matches): string => $this->replaceMatch($matches[0]),
            $text,
        );
    }

    public function assertKnownTokens(string $text): void
    {
        if (!str_contains($text, '[')) {
            return;
        }

        if (preg_match_all(self::BROAD_PATTERN, $text, $matches) === false) {
            return;
        }

        foreach ($matches[0] as $token) {
            $this->resolveTokenOrFail($token);
        }
    }

    private function replaceMatch(string $token): string
    {
        try {
            return $this->resolveTokenOrFail($token);
        } catch (InvalidArgumentException $exception) {
            if ($this->env === 'local') {
                throw $exception;
            }
            $this->logger->error('Repère de contenu invalide ou introuvable.', ['token' => $token]);

            return '';
        }
    }

    private function resolveTokenOrFail(string $token): string
    {
        $inner = substr($token, 1, -1);
        [$kind, $target] = explode(':', $inner, 2);
        if (!in_array($kind, ['prix', 'contact'], true) || preg_match(self::VALID_TARGET, $target) !== 1) {
            throw new InvalidArgumentException(sprintf('Repère inconnu : %s', $token));
        }

        try {
            return $this->resolve($kind, $target);
        } catch (RuntimeException) {
            throw new InvalidArgumentException(sprintf('Repère inconnu : %s', $token));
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

        return MoneyFormatter::euro($price, $this->locales?->current() ?? 'fr');
    }
}
