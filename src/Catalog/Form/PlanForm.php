<?php

declare(strict_types=1);

namespace App\Catalog\Form;

use App\Catalog\Dto\PlanInput;
use App\Catalog\Entity\ServicePlan;
use App\Core\Http\Request;
use App\Shared\Text\AdminTranslations;

/**
 * Analyse et valide la saisie des formules tarifaires d'un service pour une langue donnée.
 */
final class PlanForm
{
    public const int MAX_PRICE = 9999999;
    public const int MAX_NAME = 120;
    public const int MAX_TAGLINE = 190;
    public const int MAX_DELAY = 80;
    public const int MAX_FEATURES = 15;
    public const int MAX_FEATURE_LENGTH = 190;

    public function __construct(
        private readonly AdminTranslations $translations,
    ) {
    }

    /**
     * @param list<ServicePlan> $plans
     * @return array{inputs: list<PlanInput>, raw: array<string, array<string, mixed>>, errors: list<string>}
     */
    public function parseAndValidate(Request $request, array $plans, string $locale): array
    {
        $posted = $request->post('plans');
        $postedMap = is_array($posted) ? $posted : [];
        $isFrench = $locale === 'fr';
        $inputs = [];
        $raw = [];
        $errors = [];

        $highlightedCount = 0;
        foreach ($plans as $plan) {
            $entry = is_array($postedMap[$plan->code] ?? null) ? $postedMap[$plan->code] : [];
            $parsed = $this->parseSinglePlan($plan, $entry, $isFrench, $errors);
            if ($isFrench && $parsed['input']->isHighlighted === true) {
                $highlightedCount++;
            }
            $inputs[] = $parsed['input'];
            $raw[$plan->code] = $parsed['raw'];
        }
        if ($isFrench && $highlightedCount > 1) {
            $errors[] = $this->translations->get('admin.catalog.error.highlighted_single');
        }

        return ['inputs' => $inputs, 'raw' => $raw, 'errors' => $errors];
    }

    /**
     * @param array<string, mixed> $entry
     * @param list<string> $errors
     * @return array{input: PlanInput, raw: array<string, mixed>}
     */
    private function parseSinglePlan(ServicePlan $plan, array $entry, bool $isFrench, array &$errors): array
    {
        $name = $this->cleanText($entry['name'] ?? '');
        $tagline = $this->cleanText($entry['tagline'] ?? '');
        $delay = $this->cleanText($entry['delay'] ?? '');
        $featuresText = $this->cleanNewlines(is_string($entry['features'] ?? null) ? $entry['features'] : '');
        $features = $this->parseFeatures($featuresText);
        $label = $name !== '' ? $name : $plan->code;
        $this->validateText($label, $name, $tagline, $delay, $features, $isFrench, $errors);

        $rawPrice = $isFrench ? trim(is_scalar($entry['price'] ?? null) ? (string) $entry['price'] : '') : '';
        $price = $isFrench ? $this->validatePrice($label, $rawPrice, $errors) : null;
        $isHighlighted = $isFrench ? (($entry['is_highlighted'] ?? '0') === '1') : null;

        return [
            'input' => new PlanInput($plan->id, $plan->code, $price, $isHighlighted, $name, $tagline, $delay, $features),
            'raw' => [
                'price' => $rawPrice,
                'is_highlighted' => $isHighlighted ?? $plan->isHighlighted,
                'name' => $name,
                'tagline' => $tagline,
                'delay' => $delay,
                'features' => $featuresText,
            ],
        ];
    }

    /**
     * @param list<string> $features
     * @param list<string> $errors
     */
    private function validateText(
        string $label,
        string $name,
        string $tagline,
        string $delay,
        array $features,
        bool $isFrench,
        array &$errors,
    ): void {
        if ($isFrench && $name === '') {
            $errors[] = $this->translations->get('admin.catalog.error.name_required', ['plan' => $label]);
        }
        if (mb_strlen($name, 'UTF-8') > self::MAX_NAME) {
            $errors[] = $this->translations->get('admin.catalog.error.max_length', ['plan' => $label, 'max' => self::MAX_NAME]);
        }
        if (mb_strlen($tagline, 'UTF-8') > self::MAX_TAGLINE) {
            $errors[] = $this->translations->get('admin.catalog.error.max_length', ['plan' => $label, 'max' => self::MAX_TAGLINE]);
        }
        if (mb_strlen($delay, 'UTF-8') > self::MAX_DELAY) {
            $errors[] = $this->translations->get('admin.catalog.error.max_length', ['plan' => $label, 'max' => self::MAX_DELAY]);
        }
        if (count($features) > self::MAX_FEATURES) {
            $errors[] = $this->translations->get('admin.catalog.error.features_max', ['plan' => $label, 'max' => self::MAX_FEATURES]);
        }
        foreach ($features as $feature) {
            if (mb_strlen($feature, 'UTF-8') > self::MAX_FEATURE_LENGTH) {
                $errors[] = $this->translations->get('admin.catalog.error.feature_length', ['plan' => $label, 'max' => self::MAX_FEATURE_LENGTH]);
                break;
            }
        }
    }

    /** @param list<string> $errors */
    private function validatePrice(string $label, string $rawPrice, array &$errors): int
    {
        if (preg_match('/^\d+$/', $rawPrice) !== 1) {
            $errors[] = $this->translations->get('admin.catalog.error.price_invalid', ['plan' => $label]);

            return 0;
        }
        $price = (int) $rawPrice;
        if ($price < 1 || $price > self::MAX_PRICE) {
            $errors[] = $this->translations->get('admin.catalog.error.price_invalid', ['plan' => $label]);

            return 0;
        }

        return $price;
    }

    /** @return list<string> */
    private function parseFeatures(string $text): array
    {
        $lines = [];
        foreach (explode("\n", $text) as $line) {
            $trimmed = trim($line);
            if ($trimmed !== '') {
                $lines[] = $trimmed;
            }
        }

        return $lines;
    }

    private function cleanText(mixed $value): string
    {
        return is_scalar($value) ? trim($this->cleanNewlines((string) $value)) : '';
    }

    private function cleanNewlines(string $value): string
    {
        return str_replace(["\r\n", "\r"], "\n", $value);
    }
}
