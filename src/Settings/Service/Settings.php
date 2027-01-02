<?php

declare(strict_types=1);

namespace App\Settings\Service;

use App\Core\Security\SafeUrl;
use App\Settings\Contract\SettingsInterface;
use App\Settings\Enum\SettingKey;
use App\Settings\Repository\SettingRepository;
use InvalidArgumentException;

/**
 * Fournit les réglages en base avec repli sur les valeurs de départ des maquettes.
 */
final class Settings implements SettingsInterface
{
    /** @var array<string, string|bool>|null */
    private ?array $cache = null;

    public function __construct(
        private readonly SettingRepository $repository,
    ) {
    }

    public function get(SettingKey $key): string|bool
    {
        $this->warmCache();

        return $this->cache[$key->value] ?? $key->defaultValue();
    }

    /** @var list<SettingKey> */
    private const array SOCIAL_KEYS = [
        SettingKey::SocialFacebook,
        SettingKey::SocialInstagram,
        SettingKey::SocialLinkedin,
    ];

    public function set(SettingKey $key, string|bool $value): void
    {
        $expectedBool = is_bool($key->defaultValue());
        if ($expectedBool && !is_bool($value)) {
            throw new InvalidArgumentException(sprintf('Booléen attendu pour le réglage %s.', $key->value));
        }
        if (!$expectedBool && !is_string($value)) {
            throw new InvalidArgumentException(sprintf('Texte attendu pour le réglage %s.', $key->value));
        }
        if (is_string($value) && in_array($key, self::SOCIAL_KEYS, true) && trim($value) !== '' && !SafeUrl::isHttps($value)) {
            throw new InvalidArgumentException(sprintf('Adresse HTTPS invalide pour le réglage %s.', $key->value));
        }

        $normalized = is_string($value) ? trim($value) : $value;
        $this->repository->upsert($key->value, $normalized);
        if ($this->cache !== null) {
            $this->cache[$key->value] = $normalized;
        }
    }

    private function warmCache(): void
    {
        if ($this->cache !== null) {
            return;
        }

        $values = [];
        foreach ($this->repository->findAll() as $key => $setting) {
            $values[$key] = $setting->value;
        }
        $this->cache = $values;
    }
}
