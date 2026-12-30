<?php

declare(strict_types=1);

namespace App\Content\Form;

use App\Content\Dto\SectionInput;
use App\Content\Schema\SectionDefinition;
use App\Content\Service\ContentValueValidator;
use App\Core\Http\Request;
use App\Shared\Http\RequestInput;
use InvalidArgumentException;

/**
 * Lit une section depuis POST et délègue toute validation à ContentValueValidator.
 */
final class ContentSectionForm
{
    public function __construct(
        private readonly RequestInput $requestInput,
        private readonly FieldFormMapper $mapper,
        private readonly ContentValueValidator $validator,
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
            try {
                $this->validator->validateAndSanitize($field, $values[$fieldCode]);
            } catch (InvalidArgumentException $exception) {
                $errors[] = $exception->getMessage();
            }
        }

        return $errors;
    }
}
