<?php

declare(strict_types=1);

namespace App\Content\Form;

use App\Content\Enum\FieldType;
use App\Content\Schema\FieldDefinition;

/**
 * Lit et normalise les champs de type liste (tous sous-types sauf liste imbriquée).
 */
final class ContentListForm
{
    public const int MAX_ITEMS = 50;

    /**
     * @return list<array<string, mixed>>
     */
    public function read(FieldDefinition $field, mixed $raw): array
    {
        if (!is_array($raw)) {
            return [];
        }

        $items = [];
        foreach ($raw as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $row = [];
            $hasAnyValue = false;
            foreach ($field->itemFields as $subCode => $subDef) {
                $val = $this->readSubValue($subDef, $entry[$subCode] ?? null);
                if ($this->hasContent($subDef, $val)) {
                    $hasAnyValue = true;
                }
                $row[$subCode] = $val;
            }
            if ($hasAnyValue) {
                $items[] = $row;
            }
        }

        return $items;
    }

    private function readSubValue(FieldDefinition $subDef, mixed $raw): mixed
    {
        return match ($subDef->type) {
            FieldType::Flag => ($raw === '1' || $raw === 1 || $raw === true),
            FieldType::Link => [
                'label' => is_array($raw) && is_string($raw['label'] ?? null) ? $this->cleanText($raw['label']) : '',
                'url' => is_array($raw) && is_string($raw['url'] ?? null) ? trim($raw['url']) : '',
            ],
            FieldType::Image => [
                'file' => is_array($raw) && is_string($raw['file'] ?? null) ? ltrim(trim($raw['file']), '/') : '',
                'alt' => is_array($raw) && is_string($raw['alt'] ?? null) ? $this->cleanText($raw['alt']) : '',
                'is_media' => is_array($raw) && (($raw['is_media'] ?? '') === '1' || ($raw['is_media'] ?? false) === true),
            ],
            default => is_scalar($raw) ? $this->cleanText((string) $raw) : '',
        };
    }

    private function hasContent(FieldDefinition $subDef, mixed $val): bool
    {
        if ($subDef->type === FieldType::Flag) {
            return $val === true;
        }
        if ($subDef->type === FieldType::Link && is_array($val)) {
            return $val['label'] !== '' || $val['url'] !== '';
        }
        if ($subDef->type === FieldType::Image && is_array($val)) {
            return $val['file'] !== '' || $val['alt'] !== '';
        }

        return $val !== '' && $val !== null && $val !== [];
    }

    private function cleanText(string $text): string
    {
        return trim(str_replace(["\r\n", "\r"], "\n", $text));
    }
}
