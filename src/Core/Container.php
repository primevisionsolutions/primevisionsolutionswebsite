<?php

declare(strict_types=1);

namespace App\Core;

use Closure;
use ReflectionClass;
use ReflectionNamedType;
use ReflectionParameter;
use RuntimeException;

/**
 * Conteneur d'injection de dépendances à construction automatique par les types du constructeur.
 */
final class Container
{
    /** @var array<string, class-string> */
    private array $bindings = [];

    /** @var array<string, Closure> */
    private array $factories = [];

    /** @var array<string, list<class-string>> */
    private array $tags = [];

    /** @var array<string, object> */
    private array $instances = [];

    /** @var array<string, true> */
    private array $resolving = [];

    public function bind(string $interface, string $class): void
    {
        $this->bindings[$interface] = $class;
    }

    public function factory(string $id, Closure $factory): void
    {
        $this->factories[$id] = $factory;
    }

    public function tag(string $interface, string ...$classes): void
    {
        foreach ($classes as $class) {
            $this->tags[$interface][] = $class;
        }
    }

    public function get(string $id): object
    {
        if (isset($this->instances[$id])) {
            return $this->instances[$id];
        }

        if (!isset($this->factories[$id]) && isset($this->bindings[$id])) {
            return $this->get($this->bindings[$id]);
        }

        if (isset($this->resolving[$id])) {
            throw new RuntimeException(sprintf('Dépendance circulaire détectée pour : %s', $id));
        }

        $this->resolving[$id] = true;
        try {
            $instance = $this->createInstance($id);
        } finally {
            unset($this->resolving[$id]);
        }

        $this->instances[$id] = $instance;

        return $instance;
    }

    /**
     * @return list<object>
     */
    public function tagged(string $interface): array
    {
        $result = [];
        foreach ($this->tags[$interface] ?? [] as $class) {
            $result[] = $this->get($class);
        }

        return $result;
    }

    private function createInstance(string $id): object
    {
        if (isset($this->factories[$id])) {
            $object = ($this->factories[$id])($this);
            if (!is_object($object)) {
                throw new RuntimeException(sprintf('La fabrique de %s doit retourner un objet.', $id));
            }

            return $object;
        }

        $class = $this->bindings[$id] ?? $id;
        if (!class_exists($class)) {
            throw new RuntimeException(sprintf('Classe introuvable dans le conteneur : %s', $class));
        }

        return $this->autowire($class);
    }

    /**
     * @param class-string $class
     */
    private function autowire(string $class): object
    {
        $reflection = new ReflectionClass($class);
        if (!$reflection->isInstantiable()) {
            throw new RuntimeException(sprintf('Classe non instanciable : %s', $class));
        }

        $constructor = $reflection->getConstructor();
        if ($constructor === null) {
            return $reflection->newInstance();
        }

        $arguments = [];
        foreach ($constructor->getParameters() as $parameter) {
            $arguments[] = $this->resolveParameter($class, $parameter);
        }

        return $reflection->newInstanceArgs($arguments);
    }

    private function resolveParameter(string $class, ReflectionParameter $parameter): mixed
    {
        $type = $parameter->getType();
        if ($type instanceof ReflectionNamedType && !$type->isBuiltin()) {
            return $this->get($type->getName());
        }

        if ($parameter->isDefaultValueAvailable()) {
            return $parameter->getDefaultValue();
        }

        if ($parameter->allowsNull()) {
            return null;
        }

        throw new RuntimeException(sprintf(
            'Impossible de résoudre le paramètre $%s de %s.',
            $parameter->getName(),
            $class,
        ));
    }
}
