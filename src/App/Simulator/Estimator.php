<?php

declare(strict_types=1);

namespace App\Simulator;

/**
 * Simulateur de budget : calcul de l'estimation et devis PDF (moteurs src/Cms/simulator.php et src/Cms/pdf-quote.php).
 */
final class Estimator
{
    /**
     * @param array<string, mixed> $services
     * @param array<string, mixed> $tarifs
     * @param array<string, string> $slugs
     * @param array{name: string, street: string, city: string, email: string, phone: string, logo_path: string} $company
     */
    public function __construct(
        private readonly string $engineFile,
        private readonly string $pdfFile,
        private readonly array $services,
        private readonly array $tarifs,
        private readonly array $slugs,
        private readonly array $company,
    ) {}

    /**
     * @param array<mixed> $config
     * @return array<string, mixed>
     */
    public function estimate(array $config): array
    {
        require_once $this->engineFile;

        return \App\Simulator\Pricing::compute($config, $this->services, $this->tarifs, $this->slugs);
    }

    /**
     * @param array<string, mixed> $estimate
     * @param array<string, string> $client
     */
    public function quotePdf(array $estimate, array $client, string $ref): string
    {
        require_once $this->engineFile;
        require_once $this->pdfFile;

        return \App\Simulator\QuotePdf::build($estimate, $client, $this->company, $ref);
    }
}
