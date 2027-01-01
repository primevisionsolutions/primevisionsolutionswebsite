<?php

declare(strict_types=1);

namespace App\Estimate\Dto;

/**
 * Choix du visiteur dans le simulateur mobile. Les combinaisons impossibles sont corrigées par normalized().
 */
final readonly class MobileEstimateInput
{
    /**
     * @param list<string> $features
     */
    public function __construct(
        public string $idea,
        public string $tier,
        public array $features,
        public bool $ios = true,
        public bool $android = true,
        public bool $native = false,
        public bool $publish = true,
        public string $color = 'bleu',
        public bool $dark = false,
        public string $appName = '',
    ) {
    }

    public function hasBothSystems(): bool
    {
        return $this->ios && $this->android;
    }

    /**
     * Garde au moins un système et n'accepte le natif qu'avec les deux téléphones.
     */
    public function normalized(): self
    {
        $ios = $this->ios || !$this->android;

        return new self(
            idea: $this->idea,
            tier: $this->tier,
            features: $this->features,
            ios: $ios,
            android: $this->android,
            native: $this->native && $ios && $this->android,
            publish: $this->publish,
            color: $this->color,
            dark: $this->dark,
            appName: $this->appName,
        );
    }
}
