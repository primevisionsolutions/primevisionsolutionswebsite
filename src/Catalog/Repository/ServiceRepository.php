<?php

declare(strict_types=1);

namespace App\Catalog\Repository;

use App\Catalog\Entity\Service;
use App\Catalog\Entity\ServicePlan;
use App\Catalog\Entity\ServicePlanTranslation;
use App\Core\Database\Database;

/**
 * Gère les services, leurs formules tarifaires et leurs traductions en base de données.
 */
final class ServiceRepository
{
    public function __construct(
        private readonly Database $database,
    ) {
    }

    /** @return list<Service> */
    public function findAll(): array
    {
        $rows = $this->database->fetchAll(
            'SELECT id, code, slug, position, created_at, updated_at FROM service ORDER BY position ASC, code ASC',
        );

        return array_map(fn (array $row): Service => $this->hydrateService($row), $rows);
    }

    public function findByCode(string $code): ?Service
    {
        $row = $this->database->fetchOne(
            'SELECT id, code, slug, position, created_at, updated_at FROM service WHERE code = :code LIMIT 1',
            ['code' => $code],
        );

        return $row !== null ? $this->hydrateService($row) : null;
    }

    /** @return list<ServicePlan> */
    public function findPlansByServiceId(int $serviceId): array
    {
        $rows = $this->database->fetchAll(
            'SELECT id, service_id, code, price, is_monthly, is_highlighted, position, created_at, updated_at
             FROM service_plan WHERE service_id = :service_id ORDER BY position ASC, id ASC',
            ['service_id' => $serviceId],
        );

        return array_map(fn (array $row): ServicePlan => $this->hydratePlan($row), $rows);
    }

    public function findPlanPrice(string $serviceCode, string $planCode): ?int
    {
        $row = $this->database->fetchOne(
            'SELECT p.price FROM service_plan p
             INNER JOIN service s ON s.id = p.service_id
             WHERE s.code = :service_code AND p.code = :plan_code LIMIT 1',
            ['service_code' => $serviceCode, 'plan_code' => $planCode],
        );

        return $row !== null ? (int) $row['price'] : null;
    }

    public function findStartingPrice(string $serviceCode): ?int
    {
        $row = $this->database->fetchOne(
            'SELECT MIN(p.price) AS min_price FROM service_plan p
             INNER JOIN service s ON s.id = p.service_id WHERE s.code = :service_code',
            ['service_code' => $serviceCode],
        );

        return ($row !== null && $row['min_price'] !== null) ? (int) $row['min_price'] : null;
    }

    public function findPlanTranslation(int $planId, string $locale): ?ServicePlanTranslation
    {
        $row = $this->database->fetchOne(
            'SELECT plan_id, locale, name, tagline, delay, features
             FROM service_plan_translation WHERE plan_id = :plan_id AND locale = :locale LIMIT 1',
            ['plan_id' => $planId, 'locale' => $locale],
        );
        if ($row === null) {
            return null;
        }
        $decoded = json_decode((string) $row['features'], true);
        /** @var list<string> $features */
        $features = is_array($decoded) ? array_values(array_map('strval', $decoded)) : [];

        return new ServicePlanTranslation(
            planId: (int) $row['plan_id'],
            locale: (string) $row['locale'],
            name: (string) $row['name'],
            tagline: (string) $row['tagline'],
            delay: (string) $row['delay'],
            features: $features,
        );
    }

    /** @return array{id: int, created: bool} */
    public function insertServiceIfMissing(string $code, string $slug, int $position): array
    {
        $existing = $this->findByCode($code);
        if ($existing !== null) {
            return ['id' => $existing->id, 'created' => false];
        }
        $this->database->execute(
            'INSERT INTO service (code, slug, position, created_at, updated_at)
             VALUES (:code, :slug, :position, UTC_TIMESTAMP(), UTC_TIMESTAMP())',
            ['code' => $code, 'slug' => $slug, 'position' => $position],
        );

        return ['id' => $this->database->lastInsertId(), 'created' => true];
    }

    /** @return array{id: int, created: bool} */
    public function insertPlanIfMissing(
        int $serviceId,
        string $code,
        int $price,
        bool $isMonthly,
        bool $isHighlighted,
        int $position,
    ): array {
        $existing = $this->database->fetchOne(
            'SELECT id FROM service_plan WHERE service_id = :service_id AND code = :code LIMIT 1',
            ['service_id' => $serviceId, 'code' => $code],
        );
        if ($existing !== null) {
            return ['id' => (int) $existing['id'], 'created' => false];
        }
        $this->database->execute(
            'INSERT INTO service_plan (service_id, code, price, is_monthly, is_highlighted, position, created_at, updated_at)
             VALUES (:service_id, :code, :price, :is_monthly, :is_highlighted, :position, UTC_TIMESTAMP(), UTC_TIMESTAMP())',
            ['service_id' => $serviceId, 'code' => $code, 'price' => $price, 'is_monthly' => $isMonthly, 'is_highlighted' => $isHighlighted, 'position' => $position],
        );

        return ['id' => $this->database->lastInsertId(), 'created' => true];
    }

    /** @param list<string> $features */
    public function insertPlanTranslationIfMissing(
        int $planId,
        string $locale,
        string $name,
        string $tagline,
        string $delay,
        array $features,
    ): bool {
        if ($this->findPlanTranslation($planId, $locale) !== null) {
            return false;
        }
        $this->upsertPlanTranslation($planId, $locale, $name, $tagline, $delay, $features);

        return true;
    }

    public function updatePlan(int $planId, int $price, bool $isHighlighted): void
    {
        $this->database->execute(
            'UPDATE service_plan SET price = :price, is_highlighted = :is_highlighted, updated_at = UTC_TIMESTAMP()
             WHERE id = :id',
            ['id' => $planId, 'price' => $price, 'is_highlighted' => $isHighlighted ? 1 : 0],
        );
    }

    public function deletePlanTranslation(int $planId, string $locale): void
    {
        $this->database->execute(
            'DELETE FROM service_plan_translation WHERE plan_id = :plan_id AND locale = :locale',
            ['plan_id' => $planId, 'locale' => $locale],
        );
    }

    /** @param list<string> $features */
    public function upsertPlanTranslation(
        int $planId,
        string $locale,
        string $name,
        string $tagline,
        string $delay,
        array $features,
    ): void {
        $encoded = json_encode(array_values($features), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $this->database->execute(
            'INSERT INTO service_plan_translation (plan_id, locale, name, tagline, delay, features, created_at, updated_at)
             VALUES (:plan_id, :locale, :name, :tagline, :delay, :features, UTC_TIMESTAMP(), UTC_TIMESTAMP())
             ON DUPLICATE KEY UPDATE name = VALUES(name), tagline = VALUES(tagline), delay = VALUES(delay),
                features = VALUES(features), updated_at = UTC_TIMESTAMP()',
            ['plan_id' => $planId, 'locale' => $locale, 'name' => $name, 'tagline' => $tagline, 'delay' => $delay, 'features' => $encoded],
        );
    }

    /** @param array<string, mixed> $row */
    private function hydrateService(array $row): Service
    {
        return new Service(
            id: (int) $row['id'],
            code: (string) $row['code'],
            slug: (string) $row['slug'],
            position: (int) $row['position'],
            createdAt: (string) $row['created_at'],
            updatedAt: (string) $row['updated_at'],
        );
    }

    /** @param array<string, mixed> $row */
    private function hydratePlan(array $row): ServicePlan
    {
        return new ServicePlan(
            id: (int) $row['id'],
            serviceId: (int) $row['service_id'],
            code: (string) $row['code'],
            price: (int) $row['price'],
            isMonthly: (bool) $row['is_monthly'],
            isHighlighted: (bool) $row['is_highlighted'],
            position: (int) $row['position'],
            createdAt: (string) $row['created_at'],
            updatedAt: (string) $row['updated_at'],
        );
    }
}
