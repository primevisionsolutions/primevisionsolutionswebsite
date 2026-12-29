<?php

declare(strict_types=1);

namespace App\Content\Service;

use App\Activity\Contract\ActivityLoggerInterface;
use App\Content\Enum\FieldType;
use App\Content\Repository\ContentValueRepository;
use App\Content\Schema\FieldDefinition;
use App\Content\Schema\SchemaLoader;
use App\Core\Security\HtmlSanitizer;
use App\Core\Security\SafeUrl;
use App\Localization\Contract\LocaleProviderInterface;
use InvalidArgumentException;

/**
 * Valide, nettoie, enregistre et journalise les modifications de contenu (updated_by à NULL avant le prompt 02).
 */
final class ContentWriter
{
    /** @var list<string> */
    private const array IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'svg'];

    public function __construct(
        private readonly SchemaLoader $schemas,
        private readonly ContentValueRepository $repository,
        private readonly LocaleProviderInterface $locales,
        private readonly TokenReplacer $tokens,
        private readonly HtmlSanitizer $sanitizer,
        private readonly ActivityLoggerInterface $activity,
    ) {
    }

    public function save(string $key, string $locale, mixed $value): void
    {
        $field = $this->schemas->findField($key);
        if ($field === null) {
            throw new InvalidArgumentException(sprintf('Clé de contenu inconnue : %s', $key));
        }

        $normalizedLocale = strtolower(trim($locale));
        if ($normalizedLocale === '' || !$this->locales->exists($normalizedLocale)) {
            throw new InvalidArgumentException(sprintf('Langue inconnue : %s', $locale));
        }

        if ($this->isEmpty($value)) {
            $this->repository->delete($key, $normalizedLocale);
            $this->activity->log('content.reset', $key, ['locale' => $normalizedLocale]);

            return;
        }

        $sanitized = $this->validateAndSanitize($field, $value);
        $this->repository->upsert($key, $normalizedLocale, $sanitized, null);
        $this->activity->log('content.update', $key, ['locale' => $normalizedLocale]);
    }

    private function validateAndSanitize(FieldDefinition $field, mixed $value): mixed
    {
        return match ($field->type) {
            FieldType::Text, FieldType::Textarea => $this->validateString($field, $value),
            FieldType::Richtext => $this->sanitizer->sanitize($this->validateString($field, $value)),
            FieldType::Number => $this->validateNumber($field, $value),
            FieldType::Flag => (bool) $value,
            FieldType::Select => $this->validateSelect($field, $value),
            FieldType::Link => $this->validateLink($field, $value),
            FieldType::Image => $this->validateImage($field, $value),
            FieldType::List => $this->validateList($field, $value),
        };
    }

    private function validateString(FieldDefinition $field, mixed $value): string
    {
        if (!is_scalar($value)) {
            throw new InvalidArgumentException(sprintf('Texte attendu pour %s.', $field->key));
        }
        $text = trim((string) $value);
        if ($field->max !== null && mb_strlen($text, 'UTF-8') > $field->max) {
            throw new InvalidArgumentException(sprintf('Texte trop long pour %s (max %d).', $field->key, $field->max));
        }
        $this->tokens->assertKnownTokens($text);

        return $text;
    }

    private function validateNumber(FieldDefinition $field, mixed $value): int|float
    {
        if (!is_numeric($value)) {
            throw new InvalidArgumentException(sprintf('Nombre attendu pour %s.', $field->key));
        }

        return str_contains((string) $value, '.') ? (float) $value : (int) $value;
    }

    private function validateSelect(FieldDefinition $field, mixed $value): string
    {
        $selected = trim((string) $value);
        if ($field->options !== [] && !array_key_exists($selected, $field->options)) {
            throw new InvalidArgumentException(sprintf('Option invalide pour %s.', $field->key));
        }

        return $selected;
    }

    /**
     * @return array{label: string, url: string}
     */
    private function validateLink(FieldDefinition $field, mixed $value): array
    {
        if (!is_array($value)) {
            throw new InvalidArgumentException(sprintf('Lien attendu pour %s.', $field->key));
        }

        $label = $this->validateString($field, $value['label'] ?? '');
        $rawUrl = is_string($value['url'] ?? null) ? $value['url'] : '';
        $safeUrl = SafeUrl::sanitize($rawUrl, allowAnchor: true);
        if ($safeUrl === null) {
            throw new InvalidArgumentException(sprintf('Adresse de lien invalide pour %s.', $field->key));
        }

        return ['label' => $label, 'url' => $safeUrl];
    }

    /**
     * @return array<string, mixed>
     */
    private function validateImage(FieldDefinition $field, mixed $value): array
    {
        if (!is_array($value) || !is_string($value['file'] ?? null)) {
            throw new InvalidArgumentException(sprintf('Image attendue pour %s.', $field->key));
        }

        $file = ltrim(trim($value['file']), '/');
        $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if (
            $file === ''
            || str_contains($file, '..')
            || str_contains($file, '\\')
            || preg_match('/[\x00-\x1F\x7F]/', $file) === 1
            || !in_array($extension, self::IMAGE_EXTENSIONS, true)
        ) {
            throw new InvalidArgumentException(sprintf('Chemin d\'image invalide pour %s.', $field->key));
        }

        $alt = $this->validateString($field, $value['alt'] ?? '');
        $result = ['file' => $file, 'alt' => $alt, 'is_media' => (bool) ($value['is_media'] ?? false)];

        foreach (['width', 'height'] as $dimension) {
            if (isset($value[$dimension])) {
                $parsed = filter_var($value[$dimension], FILTER_VALIDATE_INT);
                if ($parsed === false || $parsed <= 0) {
                    throw new InvalidArgumentException(sprintf('Dimension %s invalide pour %s.', $dimension, $field->key));
                }
                $result[$dimension] = $parsed;
            }
        }

        return $result;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function validateList(FieldDefinition $field, mixed $value): array
    {
        if (!is_array($value)) {
            throw new InvalidArgumentException(sprintf('Liste attendue pour %s.', $field->key));
        }

        $result = [];
        foreach ($value as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $clean = [];
            foreach ($field->itemFields as $subCode => $subDef) {
                $clean[$subCode] = array_key_exists($subCode, $entry)
                    ? $this->validateAndSanitize($subDef, $entry[$subCode])
                    : $subDef->default;
            }
            $result[] = $clean;
        }

        return $result;
    }

    private function isEmpty(mixed $value): bool
    {
        if ($value === null || $value === []) {
            return true;
        }

        return is_string($value) && trim($value) === '';
    }
}
