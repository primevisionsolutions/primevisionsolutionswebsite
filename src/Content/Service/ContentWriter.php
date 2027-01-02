<?php

declare(strict_types=1);

namespace App\Content\Service;

use App\Account\Contract\CurrentAccountInterface;
use App\Activity\Contract\ActivityLoggerInterface;
use App\Content\Enum\FieldType;
use App\Content\Repository\ContentValueRepository;
use App\Content\Schema\FieldDefinition;
use App\Content\Schema\LocalePackLoader;
use App\Content\Schema\SchemaLoader;
use App\Core\Database\Database;
use App\Localization\Contract\LocaleProviderInterface;
use InvalidArgumentException;

/**
 * Enregistre en transaction les contenus validés (sans écrire de valeur identique à l'origine).
 */
final class ContentWriter
{
    public function __construct(
        private readonly Database $database,
        private readonly SchemaLoader $schemas,
        private readonly ContentValueRepository $repository,
        private readonly LocaleProviderInterface $locales,
        private readonly ContentValueValidator $validator,
        private readonly ActivityLoggerInterface $activity,
        private readonly CurrentAccountInterface $currentAccount,
        private readonly ?LocalePackLoader $localePacks = null,
    ) {
    }

    public function save(string $key, string $locale, mixed $value): void
    {
        $field = $this->schemas->findField($key);
        if ($field === null) {
            throw new InvalidArgumentException(sprintf('Clé de contenu inconnue : %s', $key));
        }
        $loc = $this->assertLocale($locale);
        $clean = $this->validator->validateAndSanitize($field, $value);
        $existing = $this->repository->findByPage(explode('.', $key, 2)[0]);
        $changed = $this->commitPrepared([$key => ['field' => $field, 'value' => $clean]], $existing, $loc);
        if ($changed !== []) {
            $action = ($clean === null || $this->matchesBaseline($field, $loc, $clean, $existing))
                ? 'content.reset'
                : 'content.update';
            $this->activity->log($action, $key, ['locale' => $loc]);
        }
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
            $prepared[$field->key] = [
                'field' => $field,
                'value' => $this->validator->validateAndSanitize($field, $values[$fieldCode]),
            ];
        }

        $changed = $this->commitPrepared($prepared, $this->repository->findByPage($pageCode), $loc);
        if ($changed !== []) {
            $this->activity->log('content.section_update', $pageCode . '.' . $sectionCode, ['locale' => $loc, 'keys' => implode(', ', $changed)]);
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
     * @param array<string, array{field: FieldDefinition, value: mixed}> $prepared
     * @param array<string, array<string, mixed>> $existing
     * @return list<string>
     */
    private function commitPrepared(array $prepared, array $existing, string $locale): array
    {
        $changed = [];
        $accountId = $this->currentAccount->id();

        $this->database->transaction(function () use ($prepared, $existing, $locale, $accountId, &$changed): void {
            foreach ($prepared as $key => $entry) {
                $field = $entry['field'];
                $value = $entry['value'];
                $hasStored = array_key_exists($locale, $existing[$key] ?? []);
                $stored = $hasStored ? $existing[$key][$locale] : null;

                if ($this->matchesBaseline($field, $locale, $value, $existing)) {
                    if ($hasStored) {
                        $this->repository->delete($key, $locale);
                        $changed[] = $key;
                    }
                    continue;
                }
                if (!$hasStored || !$this->validator->equals($field, $stored, $value)) {
                    $this->repository->upsert($key, $locale, $value, $accountId);
                    $changed[] = $key;
                }
            }
        });

        return $changed;
    }

    /**
     * @param array<string, array<string, mixed>> $existing
     */
    private function matchesBaseline(FieldDefinition $field, string $locale, mixed $value, array $existing): bool
    {
        $defaultLocale = $this->defaultLocale();
        if ($field->type === FieldType::Flag) {
            $baseline = $locale === $defaultLocale
                ? (bool) ($field->default ?? false)
                : (bool) ($existing[$field->key][$defaultLocale] ?? $field->default ?? false);

            return (bool) $value === $baseline;
        }
        if ($this->validator->isEmpty($field, $value)) {
            return true;
        }
        if ($locale === $defaultLocale) {
            return $this->validator->equals($field, $value, $field->default);
        }
        if ($this->localePacks !== null && $this->localePacks->has($locale, $field->key)) {
            return $this->validator->equals($field, $value, $this->localePacks->get($locale, $field->key));
        }

        return false;
    }

    private function assertLocale(string $locale): string
    {
        $loc = strtolower(trim($locale));
        if ($loc === '' || !$this->locales->exists($loc)) {
            throw new InvalidArgumentException(sprintf('Langue inconnue : %s', $locale));
        }

        return $loc;
    }

    private function defaultLocale(): string
    {
        return strtolower($this->locales->default()->code);
    }
}
