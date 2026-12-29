<?php

declare(strict_types=1);

namespace App\Content\Service;

use App\Activity\Contract\ActivityLoggerInterface;
use App\Content\Enum\FieldType;
use App\Content\Repository\ContentValueRepository;
use App\Content\Schema\FieldDefinition;
use App\Content\Schema\SchemaLoader;
use App\Core\Security\HtmlSanitizer;
use InvalidArgumentException;

/**
 * Valide, nettoie, enregistre et journalise les modifications de contenu (updated_by à NULL avant le prompt 02).
 */
final class ContentWriter
{
    public function __construct(
        private readonly SchemaLoader $schemas,
        private readonly ContentValueRepository $repository,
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
            FieldType::Richtext => $this->validateRichtext($field, $value),
            FieldType::Number => $this->validateNumber($field, $value),
            FieldType::Flag => (bool) $value,
            FieldType::Select => $this->validateSelect($field, $value),
            FieldType::Image, FieldType::Link => $this->validateArray($field, $value),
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

    private function validateRichtext(FieldDefinition $field, mixed $value): string
    {
        $text = $this->validateString($field, $value);

        return $this->sanitizer->sanitize($text);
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
     * @return array<string, mixed>
     */
    private function validateArray(FieldDefinition $field, mixed $value): array
    {
        if (!is_array($value)) {
            throw new InvalidArgumentException(sprintf('Données structurées attendues pour %s.', $field->key));
        }

        return $value;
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
