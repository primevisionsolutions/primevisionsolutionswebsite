<?php

declare(strict_types=1);

namespace App\Portfolio\Enum;

/**
 * Nature d'une réalisation affichée dans le portfolio (prototype ou projet client).
 */
enum ProjectKind: string
{
    case Prototype = 'prototype';
    case Client = 'client';

    public function labelKey(): string
    {
        return match ($this) {
            self::Prototype => 'admin.projects.kind.prototype',
            self::Client => 'admin.projects.kind.client',
        };
    }
}
