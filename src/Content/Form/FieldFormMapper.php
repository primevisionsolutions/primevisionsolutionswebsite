<?php

declare(strict_types=1);

namespace App\Content\Form;

use App\Content\Enum\FieldType;
use App\Content\Schema\FieldDefinition;

/**
 * Convertit chaque FieldType entre requête POST, valeur stockée et affichage dans le formulaire.
 */
final class FieldFormMapper
{
    public function __construct(
        private readonly ContentListForm $listForm,
    ) {
    }

    public function readFromPost(FieldDefinition $field, mixed $raw, bool $present): mixed
    {
        if ($field->type === FieldType::Richtext && !$present) {
            return null;
        }

        return match ($field->type) {
            FieldType::Text, FieldType::Textarea, FieldType::Richtext, FieldType::Select, FieldType::Number
                => is_scalar($raw) ? $this->cleanText((string) $raw) : '',
            FieldType::Flag => ($raw === '1' || $raw === 1 || $raw === true),
            FieldType::Link => $this->readLink($raw),
            FieldType::Image => $this->readImage($raw),
            FieldType::List => $this->listForm->read($field, $raw),
        };
    }

    public function valueForForm(FieldDefinition $field, mixed $stored, bool $isDefaultLocale, mixed $frenchValue = null, mixed $packValue = null): mixed
    {
        if ($stored !== null) {
            return $stored;
        }
        if ($field->type === FieldType::Flag) {
            return (bool) ($isDefaultLocale ? ($field->default ?? false) : ($frenchValue ?? $field->default ?? false));
        }
        if ($isDefaultLocale && $field->default !== null) {
            return $field->default;
        }
        if (!$isDefaultLocale && $packValue !== null) {
            return $packValue;
        }

        return match ($field->type) {
            FieldType::Link => ['label' => '', 'url' => ''],
            FieldType::Image => ['file' => '', 'alt' => '', 'is_media' => false],
            FieldType::List => [],
            default => '',
        };
    }

    /**
     * @return array{label: string, url: string}
     */
    private function readLink(mixed $raw): array
    {
        if (!is_array($raw)) {
            return ['label' => '', 'url' => ''];
        }

        return [
            'label' => is_string($raw['label'] ?? null) ? $this->cleanText($raw['label']) : '',
            'url' => is_string($raw['url'] ?? null) ? trim($raw['url']) : '',
        ];
    }

    /**
     * @return array{file: string, alt: string, is_media: bool}
     */
    private function readImage(mixed $raw): array
    {
        if (!is_array($raw)) {
            return ['file' => '', 'alt' => '', 'is_media' => false];
        }

        return [
            'file' => is_string($raw['file'] ?? null) ? ltrim(trim($raw['file']), '/') : '',
            'alt' => is_string($raw['alt'] ?? null) ? $this->cleanText($raw['alt']) : '',
            'is_media' => ($raw['is_media'] ?? '') === '1' || ($raw['is_media'] ?? false) === true,
        ];
    }

    private function cleanText(string $text): string
    {
        return trim(str_replace(["\r\n", "\r"], "\n", $text));
    }
}
