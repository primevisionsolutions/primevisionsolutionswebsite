<?php

declare(strict_types=1);

namespace App\Account\Form;

use App\Account\Dto\PasswordChange;
use App\Core\Http\Request;
use App\Shared\Http\RequestInput;
use App\Shared\Text\AdminTranslations;

/**
 * Valide le formulaire de changement de mot de passe (12 caractères min., confirmation identique).
 */
final class PasswordChangeForm
{
    public const int MIN_LENGTH = 12;
    public const int MAX_LENGTH = 255;

    public function __construct(
        private readonly RequestInput $input,
        private readonly AdminTranslations $translations,
    ) {
    }

    /**
     * @return array{dto: PasswordChange, errors: list<string>}
     */
    public function parseAndValidate(Request $request): array
    {
        $current = $this->input->postString($request, 'current_password');
        $new = $this->input->postString($request, 'new_password');
        $confirm = $this->input->postString($request, 'confirm_password');

        $errors = [];
        if ($current === '') {
            $errors[] = $this->translations->get('admin.security.password.error.current_required');
        }
        $length = mb_strlen($new, 'UTF-8');
        if ($length < self::MIN_LENGTH) {
            $errors[] = $this->translations->get('admin.security.password.error.too_short');
        } elseif ($length > self::MAX_LENGTH) {
            $errors[] = $this->translations->get('admin.security.password.error.too_long');
        }
        if ($new !== $confirm) {
            $errors[] = $this->translations->get('admin.security.password.error.mismatch');
        }

        return [
            'dto' => new PasswordChange($current, $new, $confirm),
            'errors' => $errors,
        ];
    }
}
