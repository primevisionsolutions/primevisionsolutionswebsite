<?php

declare(strict_types=1);

namespace App\Localization\Form;

use App\Core\Http\Request;
use App\Shared\Http\RequestInput;
use App\Shared\Text\AdminTranslations;

/**
 * Analyse et valide la création ou la modification d'une langue (code ISO 639-1, libellé, visibilité).
 */
final class LocaleForm
{
    public const int MAX_LABEL = 80;
    public const int MAX_POSITION = 999;

    /** @var list<string> */
    private const array ISO_639_1 = [
        'aa', 'ab', 'ae', 'af', 'ak', 'am', 'an', 'ar', 'as', 'av', 'ay', 'az',
        'ba', 'be', 'bg', 'bh', 'bi', 'bm', 'bn', 'bo', 'br', 'bs',
        'ca', 'ce', 'ch', 'co', 'cr', 'cs', 'cu', 'cv', 'cy',
        'da', 'de', 'dv', 'dz', 'ee', 'el', 'en', 'eo', 'es', 'et', 'eu',
        'fa', 'ff', 'fi', 'fj', 'fo', 'fr', 'fy',
        'ga', 'gd', 'gl', 'gn', 'gu', 'gv',
        'ha', 'he', 'hi', 'ho', 'hr', 'ht', 'hu', 'hy', 'hz',
        'ia', 'id', 'ie', 'ig', 'ii', 'ik', 'io', 'is', 'it', 'iu',
        'ja', 'jv', 'ka', 'kg', 'ki', 'kj', 'kk', 'kl', 'km', 'kn', 'ko', 'kr', 'ks', 'ku', 'kv', 'kw', 'ky',
        'la', 'lb', 'lg', 'li', 'ln', 'lo', 'lt', 'lu', 'lv',
        'mg', 'mh', 'mi', 'mk', 'ml', 'mn', 'mr', 'ms', 'mt', 'my',
        'na', 'nb', 'nd', 'ne', 'ng', 'nl', 'nn', 'no', 'nr', 'nv', 'ny',
        'oc', 'oj', 'om', 'or', 'os', 'pa', 'pi', 'pl', 'ps', 'pt', 'qu',
        'rm', 'rn', 'ro', 'ru', 'rw',
        'sa', 'sc', 'sd', 'se', 'sg', 'si', 'sk', 'sl', 'sm', 'sn', 'so', 'sq', 'sr', 'ss', 'st', 'su', 'sv', 'sw',
        'ta', 'te', 'tg', 'th', 'ti', 'tk', 'tl', 'tn', 'to', 'tr', 'ts', 'tt', 'tw', 'ty',
        'ug', 'uk', 'ur', 'uz', 've', 'vi', 'vo', 'wa', 'wo', 'xh', 'yi', 'yo', 'za', 'zh', 'zu',
    ];

    public function __construct(
        private readonly RequestInput $input,
        private readonly AdminTranslations $translations,
    ) {
    }

    /**
     * @return array{data: array{code: string, label: string, isActive: bool, isIndexable: bool, position: int}, raw: array<string, mixed>, errors: list<string>}
     */
    public function parseAndValidate(Request $request, ?string $fixedCode = null, bool $isDefault = false): array
    {
        $rawCode = $fixedCode ?? strtolower(trim($this->input->postString($request, 'code')));
        $label = trim($this->input->postString($request, 'label'));
        $rawPosition = trim($this->input->postString($request, 'position'));
        $isActive = $isDefault ? true : ($this->input->postString($request, 'is_active') === '1');
        $isIndexable = $isDefault ? true : ($this->input->postString($request, 'is_indexable') === '1');

        $errors = [];
        if ($fixedCode === null && !in_array($rawCode, self::ISO_639_1, true)) {
            $errors[] = $this->translations->get('admin.locales.error.code_invalid');
        }
        if ($label === '') {
            $errors[] = $this->translations->get('admin.locales.error.label_required');
        } elseif (mb_strlen($label, 'UTF-8') > self::MAX_LABEL) {
            $errors[] = $this->translations->get('admin.locales.error.label_too_long');
        }
        $position = $this->validatePosition($rawPosition, $errors);

        return [
            'data' => [
                'code' => $rawCode,
                'label' => $label,
                'isActive' => $isActive,
                'isIndexable' => $isIndexable,
                'position' => $position,
            ],
            'raw' => [
                'code' => $rawCode,
                'label' => $label,
                'is_active' => $isActive,
                'is_indexable' => $isIndexable,
                'position' => $rawPosition,
            ],
            'errors' => $errors,
        ];
    }

    /** @param list<string> $errors */
    private function validatePosition(string $raw, array &$errors): int
    {
        if ($raw === '') {
            return 10;
        }
        if (preg_match('/^\d+$/', $raw) !== 1 || (int) $raw > self::MAX_POSITION) {
            $errors[] = $this->translations->get('admin.locales.error.position_invalid');

            return 10;
        }

        return (int) $raw;
    }
}
