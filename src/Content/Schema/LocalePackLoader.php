<?php

declare(strict_types=1);

namespace App\Content\Schema;

/**
 * Charge à la demande les traductions par défaut livrées dans config/content/<locale>/<page>.php.
 */
final class LocalePackLoader
{
    /** @var array<string, array<string, mixed>> */
    private array $cache = [];

    public function __construct(
        private readonly string $schemaDir,
    ) {
    }

    public function has(string $locale, string $contentKey): bool
    {
        $map = $this->loadKeyMap($locale, $contentKey);

        return array_key_exists($contentKey, $map);
    }

    public function get(string $locale, string $contentKey): mixed
    {
        $map = $this->loadKeyMap($locale, $contentKey);

        return $map[$contentKey] ?? null;
    }

    /**
     * @return array<string, mixed>
     */
    public function loadPage(string $locale, string $page): array
    {
        $loc = strtolower(trim($locale));
        if ($loc === '' || $loc === 'fr' || preg_match('/^[a-z]{2}$/', $loc) !== 1 || preg_match('/^[a-z0-9-]+$/', $page) !== 1) {
            return [];
        }

        $cacheKey = $loc . '/' . $page;
        if (array_key_exists($cacheKey, $this->cache)) {
            return $this->cache[$cacheKey];
        }

        $file = rtrim($this->schemaDir, '/\\') . '/' . $loc . '/' . $page . '.php';
        if (!is_file($file)) {
            return $this->cache[$cacheKey] = [];
        }

        $raw = require $file;
        $flat = [];
        if (is_array($raw)) {
            foreach ($raw as $sectionCode => $fields) {
                if (!is_string($sectionCode) || !is_array($fields)) {
                    continue;
                }
                foreach ($fields as $fieldCode => $value) {
                    if (is_string($fieldCode)) {
                        $flat[$page . '.' . $sectionCode . '.' . $fieldCode] = $value;
                    }
                }
            }
        }

        return $this->cache[$cacheKey] = $flat;
    }

    /**
     * @return array<string, mixed>
     */
    private function loadKeyMap(string $locale, string $contentKey): array
    {
        $parts = explode('.', $contentKey, 3);
        if (count($parts) !== 3) {
            return [];
        }

        return $this->loadPage($locale, $parts[0]);
    }
}
