<?php

declare(strict_types=1);

namespace App\Container;

use Closure;

/**
 * Conteneur d'injection de dépendances minimaliste.
 *
 * Chaque service est déclaré par une fabrique (closure recevant le conteneur) et instancié une seule fois,
 * à la première demande. Aucune réflexion ni « magie » : les dépendances restent explicites et lisibles.
 */
final class Container
{
    /** @var array<string, Closure(self): mixed> */
    private array $factories = [];

    /** @var array<string, mixed> */
    private array $instances = [];

    /**
     * @param Closure(self): mixed $factory
     */
    public function set(string $id, Closure $factory): void
    {
        $this->factories[$id] = $factory;
        unset($this->instances[$id]);
    }

    public function has(string $id): bool
    {
        return isset($this->factories[$id]) || array_key_exists($id, $this->instances);
    }

    /**
     * @template T of object
     * @param class-string<T>|string $id
     * @return ($id is class-string<T> ? T : mixed)
     */
    public function get(string $id): mixed
    {
        if (array_key_exists($id, $this->instances)) {
            return $this->instances[$id];
        }
        if (!isset($this->factories[$id])) {
            throw new NotFoundException(sprintf('Service « %s » non déclaré dans le conteneur.', $id));
        }

        return $this->instances[$id] = ($this->factories[$id])($this);
    }
}
