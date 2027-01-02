<?php

declare(strict_types=1);

namespace App\Content\Service;

use App\Chatbot\Contract\KnowledgeSourceInterface;
use App\Chatbot\Dto\KnowledgeDocument;
use App\Content\Enum\FieldType;
use App\Content\Repository\ContentValueRepository;
use App\Content\Schema\FieldDefinition;
use App\Content\Schema\LocalePackLoader;
use App\Content\Schema\SchemaLoader;

/**
 * Confie au chatbot les textes des pages du site, relus en base à chaque reconstruction.
 */
final class ContentKnowledgeSource implements KnowledgeSourceInterface
{
    private const array READ_TYPES = [FieldType::Text, FieldType::Textarea, FieldType::Richtext, FieldType::List];

    /**
     * @param array<string, array<int|string, string|list<string>>> $sources page => sections lues, ou section => champs lus
     */
    public function __construct(
        private readonly SchemaLoader $schemas,
        private readonly ContentValueRepository $repository,
        private readonly TokenReplacer $tokens,
        private readonly array $sources,
        private readonly ?LocalePackLoader $localePacks = null,
    ) {
    }

    public function documents(string $locale): iterable
    {
        foreach ($this->sources as $pageCode => $sections) {
            if (!$this->schemas->hasPage($pageCode)) {
                continue;
            }
            $page = $this->schemas->loadPage($pageCode);
            $values = $this->repository->findByPage($pageCode);
            foreach ($sections as $name => $entry) {
                [$sectionCode, $only] = is_array($entry) ? [(string) $name, $entry] : [$entry, ['*']];
                $section = $page->sections[$sectionCode] ?? null;
                if ($section === null) {
                    continue;
                }
                $lines = [];
                foreach ($section->fields as $field) {
                    if ($this->isRead($field, $only)) {
                        $this->collect($this->value($field, $values, $locale), $lines);
                    }
                }
                if ($lines !== []) {
                    yield new KnowledgeDocument('page', $pageCode . '.' . $sectionCode, $page->label, $page->url, implode("\n", $lines));
                }
            }
        }
    }

    /** @param list<string> $patterns */
    private function isRead(FieldDefinition $field, array $patterns): bool
    {
        $parts = explode('.', $field->key);
        $code = end($parts);

        return array_any($patterns, static fn (string $pattern): bool => fnmatch($pattern, $code));
    }

    /**
     * @param array<string, array<string, mixed>> $values
     */
    private function value(FieldDefinition $field, array $values, string $locale): mixed
    {
        if (!in_array($field->type, self::READ_TYPES, true)) {
            return null;
        }
        $stored = $values[$field->key] ?? [];
        if (array_key_exists($locale, $stored)) {
            return $stored[$locale];
        }
        if ($locale !== 'fr' && $this->localePacks !== null && $this->localePacks->has($locale, $field->key)) {
            return $this->localePacks->get($locale, $field->key);
        }

        return $stored['fr'] ?? $field->default;
    }

    /**
     * Garde les phrases et écarte les adresses et les codes des listes.
     *
     * @param list<string> $lines
     */
    private function collect(mixed $value, array &$lines): void
    {
        if (is_array($value)) {
            foreach ($value as $key => $item) {
                if (!in_array($key, ['url', 'code', 'file', 'icon', 'key'], true)) {
                    $this->collect($item, $lines);
                }
            }

            return;
        }
        if (!is_string($value)) {
            return;
        }
        $text = trim(html_entity_decode(strip_tags(str_replace(['</p>', '</li>'], "\n", $value)), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($text !== '' && !str_starts_with($text, '/')) {
            $lines[] = $this->tokens->replace($text);
        }
    }
}
