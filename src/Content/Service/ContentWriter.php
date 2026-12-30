<?php

declare(strict_types=1);

namespace App\Content\Service;

use App\Account\Contract\CurrentAccountInterface;
use App\Activity\Contract\ActivityLoggerInterface;
use App\Content\Enum\FieldType;
use App\Content\Repository\ContentValueRepository;
use App\Content\Schema\FieldDefinition;
use App\Content\Schema\SchemaLoader;
use App\Core\Database\Database;
use App\Core\Security\HtmlSanitizer;
use App\Core\Security\SafeUrl;
use App\Localization\Contract\LocaleProviderInterface;
use InvalidArgumentException;

/**
 * Valide, nettoie, enregistre (sans dupliquer la valeur d'origine) et journalise les contenus.
 */
final class ContentWriter
{
    /** @var list<string> */
    private const array IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'svg'];

    public function __construct(
        private readonly Database $database,
        private readonly SchemaLoader $schemas,
        private readonly ContentValueRepository $repository,
        private readonly LocaleProviderInterface $locales,
        private readonly TokenReplacer $tokens,
        private readonly HtmlSanitizer $sanitizer,
        private readonly ActivityLoggerInterface $activity,
        private readonly CurrentAccountInterface $currentAccount,
    ) {
    }

    public function save(string $key, string $locale, mixed $value): void
    {
        $field = $this->schemas->findField($key);
        if ($field === null) {
            throw new InvalidArgumentException(sprintf('Clé de contenu inconnue : %s', $key));
        }
        $loc = $this->assertLocale($locale);
        if ($this->shouldReset($field, $value)) {
            $this->repository->delete($field->key, $loc);
            $this->activity->log('content.reset', $field->key, ['locale' => $loc]);

            return;
        }
        $clean = $this->validateAndSanitize($field, $value);
        if ($loc === strtolower($this->locales->default()->code) && $this->equalsDefault($field, $clean)) {
            $this->repository->delete($field->key, $loc);

            return;
        }
        $this->repository->upsert($field->key, $loc, $clean, $this->currentAccount->id());
        $this->activity->log('content.update', $field->key, ['locale' => $loc]);
    }

    /**
     * @param array<string, mixed> $values
     * @return list<string>
     */
    public function saveSection(string $pageCode, string $sectionCode, string $locale, array $values): array
    {
        $loc = $this->assertLocale($locale);
        $section = $this->schemas->loadPage($pageCode)->sections[$sectionCode] ?? null;
        if ($section === null) {
            throw new InvalidArgumentException(sprintf('Section inconnue : %s.%s', $pageCode, $sectionCode));
        }
        $prepared = [];
        foreach ($section->fields as $fieldCode => $field) {
            if (!array_key_exists($fieldCode, $values)) {
                continue;
            }
            $reset = $this->shouldReset($field, $values[$fieldCode]);
            $prepared[$field->key] = [
                'field' => $field, 'isReset' => $reset,
                'value' => $reset ? null : $this->validateAndSanitize($field, $values[$fieldCode]),
            ];
        }
        $changed = $this->commitPrepared($prepared, $this->repository->findByPage($pageCode), $loc);
        if ($changed !== []) {
            $this->activity->log('content.section_update', $pageCode . '.' . $sectionCode, ['locale' => $loc, 'keys' => $changed]);
        }

        return $changed;
    }

    public function resetField(string $key, string $locale): bool
    {
        if ($this->schemas->findField($key) === null) {
            throw new InvalidArgumentException(sprintf('Clé de contenu inconnue : %s', $key));
        }
        $loc = $this->assertLocale($locale);
        $this->repository->delete($key, $loc);
        $this->activity->log('content.reset', $key, ['locale' => $loc]);

        return true;
    }

    /**
     * @param array<string, array{field: FieldDefinition, isReset: bool, value: mixed}> $prepared
     * @param array<string, array<string, mixed>> $existing
     * @return list<string>
     */
    private function commitPrepared(array $prepared, array $existing, string $locale): array
    {
        $changed = [];
        $accountId = $this->currentAccount->id();
        $defaultLocale = strtolower($this->locales->default()->code);
        $this->database->transaction(function () use ($prepared, $existing, $locale, $accountId, $defaultLocale, &$changed): void {
            foreach ($prepared as $key => $entry) {
                $hasStored = array_key_exists($locale, $existing[$key] ?? []);
                $stored = $hasStored ? $existing[$key][$locale] : null;
                $matchesDefault = $locale === $defaultLocale && !$entry['isReset'] && $this->equalsDefault($entry['field'], $entry['value']);
                if ($entry['isReset'] || $matchesDefault) {
                    if ($hasStored) {
                        $this->repository->delete($key, $locale);
                        $changed[] = $key;
                    }
                    continue;
                }
                if (!$hasStored || $this->encode($stored) !== $this->encode($entry['value'])) {
                    $this->repository->upsert($key, $locale, $entry['value'], $accountId);
                    $changed[] = $key;
                }
            }
        });

        return $changed;
    }

    private function assertLocale(string $locale): string
    {
        $loc = strtolower(trim($locale));
        if ($loc === '' || !$this->locales->exists($loc)) {
            throw new InvalidArgumentException(sprintf('Langue inconnue : %s', $locale));
        }

        return $loc;
    }

    private function shouldReset(FieldDefinition $field, mixed $value): bool
    {
        return $field->type !== FieldType::Flag && ($value === null || $value === [] || (is_string($value) && trim($value) === ''));
    }

    private function equalsDefault(FieldDefinition $field, mixed $value): bool
    {
        return $field->default === null
            ? ($value === null || $value === [] || (is_string($value) && trim($value) === ''))
            : $this->encode($value) === $this->encode($field->default);
    }

    private function encode(mixed $value): string
    {
        return (string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    private function validateAndSanitize(FieldDefinition $field, mixed $value): mixed
    {
        return match ($field->type) {
            FieldType::Text, FieldType::Textarea => $this->validateString($field, $value),
            FieldType::Richtext => $this->sanitizer->sanitize($this->validateString($field, $value)),
            FieldType::Number => is_numeric($value) ? (str_contains((string) $value, '.') ? (float) $value : (int) $value) : throw new InvalidArgumentException(sprintf('Nombre attendu pour %s.', $field->key)),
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
        $safeUrl = SafeUrl::sanitize(is_string($value['url'] ?? null) ? $value['url'] : '', allowAnchor: true);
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
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if ($file === '' || str_contains($file, '..') || str_contains($file, '\\') || preg_match('/[\x00-\x1F\x7F]/', $file) === 1 || !in_array($ext, self::IMAGE_EXTENSIONS, true)) {
            throw new InvalidArgumentException(sprintf('Chemin d\'image invalide pour %s.', $field->key));
        }
        $result = ['file' => $file, 'alt' => $this->validateString($field, $value['alt'] ?? ''), 'is_media' => (bool) ($value['is_media'] ?? false)];
        foreach (['width', 'height'] as $dim) {
            if (isset($value[$dim])) {
                $parsed = filter_var($value[$dim], FILTER_VALIDATE_INT);
                if ($parsed === false || $parsed <= 0) {
                    throw new InvalidArgumentException(sprintf('Dimension %s invalide pour %s.', $dim, $field->key));
                }
                $result[$dim] = $parsed;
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
                $clean[$subCode] = array_key_exists($subCode, $entry) ? $this->validateAndSanitize($subDef, $entry[$subCode]) : $subDef->default;
            }
            $result[] = $clean;
        }

        return $result;
    }
}
