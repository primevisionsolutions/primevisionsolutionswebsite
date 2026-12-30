<?php

declare(strict_types=1);

namespace App\Content\Form;

use App\Content\Contract\TokenValidatorInterface;
use App\Content\Dto\SectionInput;
use App\Content\Enum\FieldType;
use App\Content\Schema\FieldDefinition;
use App\Content\Schema\SectionDefinition;
use App\Core\Http\Request;
use App\Core\Security\SafeUrl;
use App\Shared\Http\RequestInput;
use App\Shared\Text\AdminTranslations;
use InvalidArgumentException;

/**
 * Lit et valide tous les champs d'une section à partir de son schéma SectionDefinition.
 */
final class ContentSectionForm
{
    /** @var list<string> */
    private const array IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'svg'];

    public function __construct(
        private readonly RequestInput $requestInput,
        private readonly FieldFormMapper $mapper,
        private readonly TokenValidatorInterface $tokenValidator,
        private readonly AdminTranslations $translations,
    ) {
    }

    public function fromRequest(Request $request, string $pageCode, SectionDefinition $section, string $locale): SectionInput
    {
        $reset = trim($this->requestInput->postString($request, 'reset_field'));
        if ($reset !== '') {
            return new SectionInput($pageCode, $section->code, $locale, [], $reset);
        }

        $posted = $request->post('fields', []);
        $postedMap = is_array($posted) ? $posted : [];
        $values = [];
        foreach ($section->fields as $fieldCode => $field) {
            $present = array_key_exists($fieldCode, $postedMap);
            $val = $this->mapper->readFromPost($field, $postedMap[$fieldCode] ?? null, $present);
            if ($val !== null) {
                $values[$fieldCode] = $val;
            }
        }

        return new SectionInput($pageCode, $section->code, $locale, $values);
    }

    /**
     * @param array<string, mixed> $values
     * @return list<string>
     */
    public function validate(SectionDefinition $section, array $values): array
    {
        $errors = [];
        foreach ($section->fields as $fieldCode => $field) {
            if (!array_key_exists($fieldCode, $values)) {
                continue;
            }
            $this->validateField($field, $values[$fieldCode], $errors);
        }

        return $errors;
    }

    /**
     * @param list<string> $errors
     */
    private function validateField(FieldDefinition $field, mixed $value, array &$errors): void
    {
        if ($field->type !== FieldType::Flag && ($value === null || $value === '' || $value === [])) {
            return;
        }
        match ($field->type) {
            FieldType::Text, FieldType::Textarea, FieldType::Richtext => $this->validateText($field, $value, $errors),
            FieldType::Number => $this->validateNumber($field, $value, $errors),
            FieldType::Select => $this->validateSelect($field, $value, $errors),
            FieldType::Link => $this->validateLink($field, $value, $errors),
            FieldType::Image => $this->validateImage($field, $value, $errors),
            FieldType::List => $this->validateList($field, $value, $errors),
            FieldType::Flag => null,
        };
    }

    /**
     * @param list<string> $errors
     */
    private function validateText(FieldDefinition $field, mixed $value, array &$errors): void
    {
        $text = is_scalar($value) ? (string) $value : '';
        if ($field->max !== null && mb_strlen($text, 'UTF-8') > $field->max) {
            $errors[] = $this->translations->get('admin.content.error.max_length', ['label' => $field->label, 'max' => $field->max]);
        }
        try {
            $this->tokenValidator->assertKnownTokens($text);
        } catch (InvalidArgumentException $e) {
            $errors[] = $field->label . ' : ' . $e->getMessage();
        }
    }

    /**
     * @param list<string> $errors
     */
    private function validateNumber(FieldDefinition $field, mixed $value, array &$errors): void
    {
        if (!is_numeric($value)) {
            $errors[] = $this->translations->get('admin.content.error.number', ['label' => $field->label]);
        }
    }

    /**
     * @param list<string> $errors
     */
    private function validateSelect(FieldDefinition $field, mixed $value, array &$errors): void
    {
        if ($field->options !== [] && !array_key_exists((string) $value, $field->options)) {
            $errors[] = $this->translations->get('admin.content.error.select', ['label' => $field->label]);
        }
    }

    /**
     * @param list<string> $errors
     */
    private function validateLink(FieldDefinition $field, mixed $value, array &$errors): void
    {
        if (!is_array($value)) {
            return;
        }
        $label = (string) ($value['label'] ?? '');
        $url = (string) ($value['url'] ?? '');
        if ($label === '' && $url === '') {
            return;
        }
        $this->validateText($field, $label, $errors);
        if (SafeUrl::sanitize($url, allowAnchor: true) === null) {
            $errors[] = $this->translations->get('admin.content.error.link_url', ['label' => $field->label]);
        }
    }

    /**
     * @param list<string> $errors
     */
    private function validateImage(FieldDefinition $field, mixed $value, array &$errors): void
    {
        if (!is_array($value)) {
            return;
        }
        $file = ltrim(trim((string) ($value['file'] ?? '')), '/');
        $alt = (string) ($value['alt'] ?? '');
        if ($file === '' && $alt === '') {
            return;
        }
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if ($file === '' || str_contains($file, '..') || str_contains($file, '\\') || !in_array($ext, self::IMAGE_EXTENSIONS, true)) {
            $errors[] = $this->translations->get('admin.content.error.image_file', ['label' => $field->label]);
        }
        if (mb_strlen($alt, 'UTF-8') > 255) {
            $errors[] = $this->translations->get('admin.content.error.max_length', ['label' => $field->label, 'max' => 255]);
        }
    }

    /**
     * @param list<string> $errors
     */
    private function validateList(FieldDefinition $field, mixed $value, array &$errors): void
    {
        if (!is_array($value)) {
            return;
        }
        if (count($value) > ContentListForm::MAX_ITEMS) {
            $errors[] = $this->translations->get('admin.content.error.list_max', ['label' => $field->label, 'max' => ContentListForm::MAX_ITEMS]);

            return;
        }
        foreach ($value as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            foreach ($field->itemFields as $subCode => $subDef) {
                if (array_key_exists($subCode, $entry)) {
                    $this->validateField($subDef, $entry[$subCode], $errors);
                }
            }
        }
    }
}
