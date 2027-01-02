<?php

declare(strict_types=1);

namespace App\Content\Enum;

/**
 * Types de champs autorisés dans les schémas config/content/*.php.
 */
enum FieldType: string
{
    case Text = 'text';
    case Textarea = 'textarea';
    case Richtext = 'richtext';
    case Image = 'image';
    case Link = 'link';
    case Number = 'number';
    case Flag = 'flag';
    case Select = 'select';
    case List = 'list';
}
