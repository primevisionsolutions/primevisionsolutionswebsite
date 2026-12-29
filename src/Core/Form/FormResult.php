<?php

declare(strict_types=1);

namespace App\Core\Form;

/**
 * Résultat immuable du traitement d'un formulaire.
 */
final readonly class FormResult
{
    /**
     * @param array<string, string> $errors
     * @param array<string, mixed> $old
     */
    public function __construct(
        private bool $valid,
        private ?object $data = null,
        private array $errors = [],
        private array $old = [],
    ) {
    }

    public static function valid(object $data): self
    {
        return new self(valid: true, data: $data);
    }

    /**
     * @param array<string, string> $errors
     * @param array<string, mixed> $old
     */
    public static function invalid(array $errors, array $old = []): self
    {
        return new self(valid: false, errors: $errors, old: $old);
    }

    public function isValid(): bool
    {
        return $this->valid;
    }

    public function data(): ?object
    {
        return $this->data;
    }

    /**
     * @return array<string, string>
     */
    public function errors(): array
    {
        return $this->errors;
    }

    /**
     * @return array<string, mixed>
     */
    public function old(): array
    {
        return $this->old;
    }
}
