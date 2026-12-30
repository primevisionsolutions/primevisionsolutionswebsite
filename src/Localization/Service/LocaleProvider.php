<?php

declare(strict_types=1);

namespace App\Localization\Service;

use App\Localization\Contract\LocaleProviderInterface;
use App\Localization\Entity\Locale;
use App\Localization\Repository\LocaleRepository;

/**
 * Fournit les langues configurées en base avec mise en cache par requête.
 */
final class LocaleProvider implements LocaleProviderInterface
{
    /** @var list<Locale>|null */
    private ?array $allCache = null;

    /** @var list<Locale>|null */
    private ?array $activeCache = null;

    /** @var list<Locale>|null */
    private ?array $indexableCache = null;

    private ?Locale $defaultCache = null;

    private ?string $currentCode = null;

    public function __construct(
        private readonly LocaleRepository $repository,
    ) {
    }

    /**
     * @return list<Locale>
     */
    public function all(): array
    {
        if ($this->allCache === null) {
            $all = $this->repository->findAll();
            $this->allCache = $all !== [] ? $all : [$this->fallbackFrench()];
        }

        return $this->allCache;
    }

    /**
     * @return list<Locale>
     */
    public function active(): array
    {
        if ($this->activeCache === null) {
            $active = $this->repository->findActive();
            $this->activeCache = $active !== [] ? $active : [$this->fallbackFrench()];
        }

        return $this->activeCache;
    }

    /**
     * @return list<Locale>
     */
    public function indexable(): array
    {
        if ($this->indexableCache === null) {
            $indexable = $this->repository->findIndexable();
            $this->indexableCache = $indexable !== [] ? $indexable : [$this->default()];
        }

        return $this->indexableCache;
    }

    public function default(): Locale
    {
        if ($this->defaultCache === null) {
            $this->defaultCache = $this->repository->findDefault() ?? $this->fallbackFrench();
        }

        return $this->defaultCache;
    }

    public function current(): string
    {
        return $this->currentCode ?? $this->default()->code;
    }

    public function setCurrent(string $code): void
    {
        $this->currentCode = strtolower(trim($code));
    }

    public function exists(string $code): bool
    {
        return $this->repository->findByCode($code) !== null;
    }

    private function fallbackFrench(): Locale
    {
        return new Locale(
            id: 0,
            code: 'fr',
            label: 'Français',
            isDefault: true,
            isActive: true,
            isIndexable: true,
            position: 1,
            createdAt: '',
            updatedAt: '',
        );
    }
}
