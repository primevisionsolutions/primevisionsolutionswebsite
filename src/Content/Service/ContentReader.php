<?php

declare(strict_types=1);

namespace App\Content\Service;

use App\Content\Contract\ContentReaderInterface;
use App\Content\Repository\ContentValueRepository;
use App\Content\Schema\FieldDefinition;
use App\Content\Schema\SchemaLoader;
use App\Core\Log\Logger;
use App\Core\Security\HtmlSanitizer;
use App\Localization\Contract\LocaleProviderInterface;
use InvalidArgumentException;

/**
 * Lit les contenus modifiables avec repli : langue demandée, français, puis schéma.
 */
final class ContentReader implements ContentReaderInterface
{
    /** @var array<string, array<string, array<string, mixed>>> */
    private array $pageCache = [];

    public function __construct(
        private readonly SchemaLoader $schemas,
        private readonly ContentValueRepository $repository,
        private readonly LocaleProviderInterface $locales,
        private readonly TokenReplacer $tokens,
        private readonly HtmlSanitizer $sanitizer,
        private readonly Logger $logger,
        private readonly string $env,
    ) {
    }

    public function text(string $key, ?string $locale = null): string
    {
        $value = $this->rawValue($key, $locale);
        if (!is_scalar($value)) {
            return '';
        }

        return $this->tokens->replace((string) $value);
    }

    public function html(string $key, ?string $locale = null): string
    {
        $value = $this->text($key, $locale);

        return $value !== '' ? $this->sanitizer->sanitize($value) : '';
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function items(string $key, ?string $locale = null): array
    {
        $value = $this->rawValue($key, $locale);
        if (!is_array($value)) {
            return [];
        }

        $items = [];
        foreach ($value as $item) {
            if (is_array($item)) {
                $items[] = $this->replaceItemTokens($item);
            }
        }

        return $items;
    }

    public function flag(string $key): bool
    {
        return (bool) $this->rawValue($key, null);
    }

    /**
     * @return array<string, mixed>
     */
    public function section(string $page, string $section, ?string $locale = null): array
    {
        $pageDefinition = $this->schemas->loadPage($page);
        $sectionDefinition = $pageDefinition->sections[$section] ?? null;
        if ($sectionDefinition === null) {
            $this->handleUnknownKey($page . '.' . $section);

            return [];
        }

        $result = [];
        foreach ($sectionDefinition->fields as $fieldCode => $field) {
            $raw = $this->resolveFieldValue($field, $locale);
            $result[$fieldCode] = $this->formatForSection($raw);
        }

        return $result;
    }

    /**
     * Retourne la valeur brute d'un champ (utile pour les images et les liens).
     */
    public function rawValue(string $key, ?string $locale = null): mixed
    {
        $field = $this->schemas->findField($key);
        if ($field === null) {
            $this->handleUnknownKey($key);

            return null;
        }

        return $this->resolveFieldValue($field, $locale);
    }

    private function resolveFieldValue(FieldDefinition $field, ?string $locale): mixed
    {
        $targetLocale = $locale !== null && $locale !== '' ? strtolower($locale) : $this->locales->current();
        $pageCode = explode('.', $field->key, 2)[0];

        if (!isset($this->pageCache[$pageCode])) {
            $this->pageCache[$pageCode] = $this->repository->findByPage($pageCode);
        }

        $values = $this->pageCache[$pageCode][$field->key] ?? [];
        if (array_key_exists($targetLocale, $values)) {
            return $values[$targetLocale];
        }
        if (array_key_exists('fr', $values)) {
            return $values['fr'];
        }

        return $field->default;
    }

    /**
     * @param array<string, mixed> $item
     * @return array<string, mixed>
     */
    private function replaceItemTokens(array $item): array
    {
        $result = [];
        foreach ($item as $k => $val) {
            $result[$k] = is_string($val) ? $this->tokens->replace($val) : $val;
        }

        return $result;
    }

    private function formatForSection(mixed $value): mixed
    {
        if (is_string($value)) {
            return $this->tokens->replace($value);
        }
        if (is_array($value)) {
            $formatted = [];
            foreach ($value as $k => $v) {
                $formatted[$k] = $this->formatForSection($v);
            }

            return $formatted;
        }

        return $value;
    }

    private function handleUnknownKey(string $key): void
    {
        if ($this->env === 'local') {
            throw new InvalidArgumentException(sprintf('Clé de contenu inconnue : %s', $key));
        }

        $this->logger->error('Clé de contenu inconnue.', ['key' => $key]);
    }
}
