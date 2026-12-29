<?php

declare(strict_types=1);

namespace App\Settings\Contract;

use App\Settings\Enum\SettingKey;

/**
 * Contrat de lecture et d'écriture des réglages et coordonnées du site.
 */
interface SettingsInterface
{
    public function get(SettingKey $key): string|bool;

    public function set(SettingKey $key, string|bool $value): void;
}
