<?php

declare(strict_types=1);

namespace App\Localization\Service;

use App\Activity\Contract\ActivityLoggerInterface;
use App\Localization\Entity\Locale;
use App\Localization\Repository\LocaleRepository;

/**
 * Orchestre l'ajout, la modification et la visibilité des langues avec protection de la langue par défaut.
 */
final class LocaleManager
{
    public function __construct(
        private readonly LocaleRepository $repository,
        private readonly ActivityLoggerInterface $activityLogger,
    ) {
    }

    /**
     * @return array{ok: bool, error?: string}
     */
    public function create(string $code, string $label, bool $isActive, bool $isIndexable, int $position): array
    {
        if ($this->repository->findByCode($code) !== null) {
            return ['ok' => false, 'error' => 'admin.locales.error.code_taken'];
        }
        $this->repository->insertIfMissing($code, $label, false, $isActive, $isIndexable, $position);
        $this->activityLogger->log('locale.created', $code);

        return ['ok' => true];
    }

    /**
     * @return array{ok: bool, changed: bool, error?: string}
     */
    public function update(Locale $locale, string $label, bool $isActive, bool $isIndexable, int $position): array
    {
        if ($locale->isDefault && !$isActive) {
            return ['ok' => false, 'changed' => false, 'error' => 'admin.locales.error.default_required'];
        }
        if ($locale->isDefault && !$isIndexable) {
            return ['ok' => false, 'changed' => false, 'error' => 'admin.locales.error.default_indexable'];
        }
        $unchanged = $locale->label === $label
            && $locale->isActive === $isActive
            && $locale->isIndexable === $isIndexable
            && $locale->position === $position;
        if ($unchanged) {
            return ['ok' => true, 'changed' => false];
        }
        $this->repository->upsert($locale->code, $label, $locale->isDefault, $isActive, $isIndexable, $position);
        $this->activityLogger->log('locale.updated', $locale->code);

        return ['ok' => true, 'changed' => true];
    }

    /**
     * @return array{ok: bool, changed: bool, error?: string}
     */
    public function setActive(Locale $locale, bool $isActive): array
    {
        if ($locale->isDefault && !$isActive) {
            return ['ok' => false, 'changed' => false, 'error' => 'admin.locales.error.default_required'];
        }
        if ($locale->isActive === $isActive) {
            return ['ok' => true, 'changed' => false];
        }
        $this->repository->upsert($locale->code, $locale->label, $locale->isDefault, $isActive, $locale->isIndexable, $locale->position);
        $this->activityLogger->log($isActive ? 'locale.shown' : 'locale.hidden', $locale->code);

        return ['ok' => true, 'changed' => true];
    }
}
