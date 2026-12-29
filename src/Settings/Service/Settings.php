<?php

declare(strict_types=1);

namespace App\Settings\Service;

use App\Settings\Contract\SettingsInterface;
use App\Settings\Enum\SettingKey;
use App\Settings\Repository\SettingRepository;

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

    public function set(SettingKey $key, string|bool $value): void
    {
        $this->repository->upsert($key->value, $value);
        if ($this->cache !== null) {
            $this->cache[$key->value] = $value;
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
