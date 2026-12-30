<?php

declare(strict_types=1);

namespace App\Content\Schema;

use App\Content\Contract\ContentSchemaProviderInterface;
use App\Content\Enum\FieldType;
use RuntimeException;

/**
 * Charge et valide les fichiers config/content/*.php, chacun lu une seule fois par requête.
 */
final class SchemaLoader implements ContentSchemaProviderInterface
{
    /** @var array<string, PageDefinition> */
    private array $pages = [];

    private bool $allLoaded = false;

    public function __construct(
        private readonly string $schemaDir,
    ) {
    }

    public function hasPage(string $page): bool
    {
        if (preg_match('/^[a-z0-9-]+$/', $page) !== 1) {
            return false;
        }

        return is_file(rtrim($this->schemaDir, '/\\') . '/' . $page . '.php');
    }

    public function loadPage(string $page): PageDefinition
    {
        if (isset($this->pages[$page])) {
            return $this->pages[$page];
        }

        $file = rtrim($this->schemaDir, '/\\') . '/' . $page . '.php';
        if (!is_file($file)) {
            throw new RuntimeException(sprintf('Fichier de schéma introuvable : %s.php', $page));
        }

        $definition = $this->parseFile($file);
        $this->pages[$page] = $definition;

        return $definition;
    }

    /**
     * @return array<string, PageDefinition>
     */
    public function loadAll(): array
    {
        if ($this->allLoaded) {
            return $this->pages;
        }

        $files = glob(rtrim($this->schemaDir, '/\\') . '/*.php') ?: [];
        sort($files, SORT_STRING);
        foreach ($files as $file) {
            $page = basename($file, '.php');
            if (!isset($this->pages[$page])) {
                $this->pages[$page] = $this->parseFile($file);
            }
        }
        $this->allLoaded = true;

        return $this->pages;
    }

    public function findField(string $contentKey): ?FieldDefinition
    {
        $parts = explode('.', $contentKey, 3);
        if (count($parts) !== 3) {
            return null;
        }

        [$pageCode, $sectionCode, $fieldCode] = $parts;
        $file = rtrim($this->schemaDir, '/\\') . '/' . $pageCode . '.php';
        if (!is_file($file)) {
            return null;
        }

        $page = $this->loadPage($pageCode);

        return $page->sections[$sectionCode]->fields[$fieldCode] ?? null;
    }

    private function parseFile(string $file): PageDefinition
    {
        $filename = basename($file);
        $raw = require $file;
        if (!is_array($raw) || !is_string($raw['page'] ?? null) || !is_array($raw['sections'] ?? null)) {
            throw new RuntimeException(sprintf('Schéma invalide dans %s : page ou sections manquant.', $filename));
        }

        $pageCode = $raw['page'];
        $expectedCode = basename($file, '.php');
        if ($pageCode !== $expectedCode) {
            throw new RuntimeException(sprintf(
                'Schéma invalide dans %s : la clé « page » (%s) ne correspond pas au nom du fichier.',
                $filename,
                $pageCode,
            ));
        }
        $sections = $this->parseSections($filename, $pageCode, $raw['sections']);

        return new PageDefinition(
            page: $pageCode,
            label: (string) ($raw['label'] ?? $pageCode),
            url: (string) ($raw['url'] ?? '/'),
            sections: $sections,
        );
    }

    /**
     * @param array<mixed, mixed> $rawSections
     * @return array<string, SectionDefinition>
     */
    private function parseSections(string $filename, string $pageCode, array $rawSections): array
    {
        $sections = [];
        foreach ($rawSections as $sectionCode => $sectionRaw) {
            if (!is_string($sectionCode) || !is_array($sectionRaw) || !is_array($sectionRaw['fields'] ?? null)) {
                throw new RuntimeException(sprintf('Section invalide dans %s : %s', $filename, (string) $sectionCode));
            }
            $fields = [];
            foreach ($sectionRaw['fields'] as $fieldCode => $fieldRaw) {
                $fullKey = sprintf('%s.%s.%s', $pageCode, $sectionCode, (string) $fieldCode);
                $fields[(string) $fieldCode] = $this->parseField($filename, $fullKey, $fieldRaw);
            }
            $sections[$sectionCode] = new SectionDefinition(
                code: $sectionCode,
                label: (string) ($sectionRaw['label'] ?? $sectionCode),
                fields: $fields,
            );
        }

        return $sections;
    }

    private function parseField(string $filename, string $fullKey, mixed $raw): FieldDefinition
    {
        if (!is_array($raw) || !is_string($raw['type'] ?? null)) {
            throw new RuntimeException(sprintf('Champ invalide dans %s pour la clé %s.', $filename, $fullKey));
        }

        $type = FieldType::tryFrom($raw['type']);
        if ($type === null) {
            throw new RuntimeException(sprintf(
                'Type de champ inconnu « %s » dans %s pour la clé %s.',
                $raw['type'],
                $filename,
                $fullKey,
            ));
        }

        $itemFields = [];
        if ($type === FieldType::List && is_array($raw['of'] ?? null)) {
            foreach ($raw['of'] as $subCode => $subRaw) {
                $itemFields[(string) $subCode] = $this->parseField($filename, $fullKey . '.' . (string) $subCode, $subRaw);
            }
        }

        /** @var array<string, string> $options */
        $options = is_array($raw['options'] ?? null) ? array_map('strval', $raw['options']) : [];

        return new FieldDefinition(
            key: $fullKey,
            type: $type,
            label: (string) ($raw['label'] ?? $fullKey),
            default: $raw['default'] ?? null,
            max: isset($raw['max']) ? (int) $raw['max'] : null,
            options: $options,
            itemFields: $itemFields,
        );
    }
}
