<?php

declare(strict_types=1);

namespace App\Content\Service;

use App\Content\Contract\TokenValidatorInterface;
use App\Content\Enum\FieldType;
use App\Content\Form\ContentListForm;
use App\Content\Schema\FieldDefinition;
use App\Core\Security\HtmlSanitizer;
use App\Core\Security\SafeUrl;
use App\Shared\Text\AdminTranslations;
use InvalidArgumentException;

/**
 * Source unique de validation, nettoyage et comparaison canonique des valeurs de contenu.
 */
final class ContentValueValidator
{
    /** @var list<string> */
    private const array IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'svg'];
    /** @var list<string> */
    private const array TECHNICAL_PLACEHOLDERS = ['{lien}', '{ref}', '{reference}'];

    public function __construct(
        private readonly TokenValidatorInterface $tokens,
        private readonly HtmlSanitizer $sanitizer,
        private readonly AdminTranslations $translations,
        private readonly string $assetsImagesRoot,
        private readonly string $mediaRoot,
    ) {}

    public function normalizeNewlines(string $text): string
    {
        return str_replace(["\r\n", "\r"], "\n", $text);
    }

    public function isEmpty(FieldDefinition $field, mixed $value): bool
    {
        if ($field->type === FieldType::Flag) {
            return false;
        }
        if ($value === null || $value === [] || (is_string($value) && trim($this->normalizeNewlines($value)) === '')) {
            return true;
        }
        return ($field->type === FieldType::Link && is_array($value)
            && trim((string) ($value['label'] ?? '')) === '' && trim((string) ($value['url'] ?? '')) === '')
            || ($field->type === FieldType::Image && is_array($value)
                && trim((string) ($value['file'] ?? '')) === '' && trim((string) ($value['alt'] ?? '')) === '');
    }

    public function equals(FieldDefinition $field, mixed $a, mixed $b): bool
    {
        return $this->encode($this->normalizeForCompare($field, $a))
            === $this->encode($this->normalizeForCompare($field, $b));
    }

    public function normalizeForCompare(FieldDefinition $field, mixed $value): mixed
    {
        if ($field->type === FieldType::Flag) {
            return (bool) ($value ?? false);
        }
        if ($this->isEmpty($field, $value)) {
            return null;
        }
        return $this->canonicalize(match ($field->type) {
            FieldType::Text, FieldType::Textarea, FieldType::Richtext, FieldType::Select => trim($this->normalizeNewlines((string) $value)),
            FieldType::Number => is_numeric($value) ? (str_contains((string) $value, '.') ? (float) $value : (int) $value) : $value,
            FieldType::Link => ['label' => trim($this->normalizeNewlines((string) ($value['label'] ?? ''))), 'url' => trim((string) ($value['url'] ?? ''))],
            FieldType::Image => ['file' => ltrim(trim((string) ($value['file'] ?? '')), '/'), 'alt' => trim($this->normalizeNewlines((string) ($value['alt'] ?? ''))), 'is_media' => (bool) ($value['is_media'] ?? false)],
            FieldType::List => $this->normalizeListForCompare($field, $value),
            default => $value,
        });
    }

    public function validateAndSanitize(FieldDefinition $field, mixed $value): mixed
    {
        if ($this->isEmpty($field, $value)) {
            return $field->type === FieldType::Flag ? false : null;
        }
        return match ($field->type) {
            FieldType::Text, FieldType::Textarea => $this->validateString($field, $value),
            FieldType::Richtext => $this->sanitizer->sanitize($this->validateString($field, $value)),
            FieldType::Number => is_numeric($value) ? (str_contains((string) $value, '.') ? (float) $value : (int) $value) : $this->fail('admin.content.error.number', $field),
            FieldType::Flag => ($value === '1' || $value === 1 || $value === true),
            FieldType::Select => $this->validateSelect($field, $value),
            FieldType::Link => $this->validateLink($field, $value),
            FieldType::Image => $this->validateImage($field, $value),
            FieldType::List => $this->validateList($field, $value),
        };
    }

    private function validateString(FieldDefinition $field, mixed $value): string
    {
        $text = is_scalar($value) ? trim($this->normalizeNewlines((string) $value)) : $this->fail('admin.content.error.max_length', $field, ['max' => $field->max ?? 0]);
        if ($field->max !== null && mb_strlen($text, 'UTF-8') > $field->max) {
            $this->fail('admin.content.error.max_length', $field, ['max' => $field->max]);
        }
        $this->tokens->assertKnownTokens($text);
        foreach (is_string($field->default) ? self::TECHNICAL_PLACEHOLDERS : [] as $p) {
            if (str_contains($field->default, $p) && !str_contains($text, $p)) {
                $this->fail('admin.content.error.missing_placeholder', $field, ['placeholder' => $p]);
            }
        }
        return $text;
    }

    private function validateSelect(FieldDefinition $field, mixed $value): string
    {
        $selected = trim((string) $value);
        if ($field->options !== [] && !array_key_exists($selected, $field->options)) {
            $this->fail('admin.content.error.select', $field);
        }
        return $selected;
    }

    /** @return array{label: string, url: string} */
    private function validateLink(FieldDefinition $field, mixed $value): array
    {
        if (!is_array($value)) {
            $this->fail('admin.content.error.link_url', $field);
        }
        $label = $this->validateString($field, $value['label'] ?? '');
        $rawUrl = trim(is_string($value['url'] ?? null) ? $value['url'] : '');
        if ($rawUrl === '') {
            $this->fail('admin.content.error.link_url_required', $field);
        }
        $safeUrl = SafeUrl::sanitize($rawUrl, allowAnchor: true) ?? $this->fail('admin.content.error.link_url', $field);
        return ['label' => $label, 'url' => $safeUrl];
    }

    /**
     * @param list<string>|null $allowedEmptyAltFiles
     * @return array{file: string, alt: string, is_media: bool}
     */
    private function validateImage(FieldDefinition $field, mixed $value, ?array $allowedEmptyAltFiles = null): array
    {
        if (!is_array($value) || !is_string($value['file'] ?? null)) {
            $this->fail('admin.content.error.image_file', $field);
        }
        $file = ltrim(trim($value['file']), '/');
        $isMedia = (bool) ($value['is_media'] ?? false);
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if ($file === '' || str_contains($file, '..') || str_contains($file, '\\') || preg_match('/[\x00-\x1F\x7F]/', $file) === 1 || !in_array($ext, self::IMAGE_EXTENSIONS, true)) {
            $this->fail('admin.content.error.image_file', $field);
        }
        if (!is_file(rtrim($isMedia ? $this->mediaRoot : $this->assetsImagesRoot, '/\\') . '/' . $file)) {
            $this->fail('admin.content.error.image_missing', $field);
        }
        $alt = trim($this->normalizeNewlines(is_scalar($value['alt'] ?? null) ? (string) $value['alt'] : ''));
        $defaultAlt = is_array($field->default) && is_string($field->default['alt'] ?? null) ? trim($field->default['alt']) : '';
        $emptyAllowed = $allowedEmptyAltFiles !== null ? in_array($file, $allowedEmptyAltFiles, true) : $defaultAlt === '';
        if ($alt === '' && !$emptyAllowed) {
            $this->fail('admin.content.error.image_alt_required', $field);
        }
        if (mb_strlen($alt, 'UTF-8') > 255) {
            $this->fail('admin.content.error.max_length', $field, ['max' => 255]);
        }
        return ['file' => $file, 'alt' => $alt, 'is_media' => $isMedia];
    }

    /** @return list<array<string, mixed>> */
    private function validateList(FieldDefinition $field, mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }
        if (count($value) > ContentListForm::MAX_ITEMS) {
            $this->fail('admin.content.error.list_max', $field, ['max' => ContentListForm::MAX_ITEMS]);
        }
        $allowedEmpty = $this->collectAllowedEmptyAltFiles($field);
        $result = [];
        foreach ($value as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $clean = [];
            $hasValue = false;
            foreach ($field->itemFields as $subCode => $subDef) {
                if ($subDef->type === FieldType::List) {
                    $this->fail('admin.content.error.nested_list', $field);
                }
                $raw = $entry[$subCode] ?? null;
                $val = !array_key_exists($subCode, $entry) ? null : ($subDef->type === FieldType::Image && !$this->isEmpty($subDef, $raw)
                    ? $this->validateImage($subDef, $raw, $allowedEmpty[$subCode] ?? [])
                    : $this->validateAndSanitize($subDef, $raw));
                $hasValue = $hasValue || ($val !== null && $val !== '' && ($subDef->type !== FieldType::Flag || $val === true));
                $clean[$subCode] = $val;
            }
            if ($hasValue) {
                $result[] = $clean;
            }
        }
        return $result;
    }

    /** @return array<string, list<string>> */
    /** @return array<string, list<string>> */
    private function collectAllowedEmptyAltFiles(FieldDefinition $field): array
    {
        $allowed = [];
        foreach (is_array($field->default) ? $field->default : [] as $row) {
            foreach (is_array($row) ? $field->itemFields : [] as $subCode => $subDef) {
                $img = $subDef->type === FieldType::Image && is_array($row[$subCode] ?? null) ? $row[$subCode] : null;
                if ($img !== null && trim((string) ($img['alt'] ?? '')) === '' && is_string($img['file'] ?? null)) {
                    $allowed[$subCode][] = ltrim(trim($img['file']), '/');
                }
            }
        }
        return $allowed;
    }

    /** @return list<array<string, mixed>> */
    private function normalizeListForCompare(FieldDefinition $field, mixed $value): array
    {
        $rows = [];
        foreach (array_filter(is_array($value) ? array_values($value) : [], 'is_array') as $entry) {
            $clean = [];
            foreach ($field->itemFields as $subCode => $subDef) {
                $clean[$subCode] = $this->normalizeForCompare($subDef, $entry[$subCode] ?? null);
            }
            $rows[] = $clean;
        }
        return $rows;
    }

    private function canonicalize(mixed $value): mixed
    {
        if (!is_array($value)) {
            return $value;
        }
        if (!array_is_list($value)) {
            ksort($value);
        }
        return array_map(fn (mixed $item): mixed => $this->canonicalize($item), $value);
    }

    /** @param array<string, scalar> $extra */
    private function fail(string $key, FieldDefinition $field, array $extra = []): never
    {
        throw new InvalidArgumentException($this->translations->get($key, ['label' => $field->label, ...$extra]));
    }

    private function encode(mixed $value): string
    {
        return (string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }
}
