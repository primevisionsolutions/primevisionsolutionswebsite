<?php

declare(strict_types=1);

namespace App\Careers;

use App\Http\Request;

/**
 * Filtres de la liste des offres, lus dans l'URL (?dept=…&skill=…&q=…).
 */
final class JobFilters
{
    public function __construct(
        public readonly string $department = 'all',
        public readonly string $skill = '',
        public readonly string $query = '',
    ) {}

    public static function fromRequest(Request $request): self
    {
        return new self(
            isset($request->query['dept']) ? trim($request->query('dept', 'all')) : 'all',
            mb_strtolower(trim($request->query('skill')), 'UTF-8'),
            trim($request->query('q')),
        );
    }

    public function isActive(): bool
    {
        return ($this->department !== '' && $this->department !== 'all') || $this->skill !== '' || $this->query !== '';
    }
}
