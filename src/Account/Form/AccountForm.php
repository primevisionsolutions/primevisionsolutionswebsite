<?php

declare(strict_types=1);

namespace App\Account\Form;

use App\Account\Dto\AccountInput;
use App\Core\Form\FormInterface;
use App\Core\Form\FormResult;
use App\Core\Http\Request;
use App\Core\Security\AccountRole;
use App\Core\Validation\Validator;

/**
 * Lit et valide le formulaire de création ou d'édition d'un compte d'administration.
 */
final class AccountForm implements FormInterface
{
    private const int MIN_PASSWORD_LENGTH = 12;

    public function __construct(
        private readonly Validator $validator,
    ) {
    }

    public function handle(Request $request, bool $isNew = true): FormResult
    {
        $displayName = trim((string) $request->post('display_name', ''));
        $email = mb_strtolower(trim((string) $request->post('email', '')), 'UTF-8');
        $roleRaw = (string) $request->post('role', AccountRole::Editor->value);
        $isActive = (string) $request->post('is_active', '0') === '1';
        $password = (string) $request->post('password', '');
        $passwordConfirm = (string) $request->post('password_confirm', '');

        $old = [
            'display_name' => $displayName,
            'email' => $email,
            'role' => $roleRaw,
            'is_active' => $isActive ? '1' : '0',
        ];

        $errors = $this->validateFields($displayName, $email, $roleRaw, $password, $passwordConfirm, $isNew);
        if ($errors !== []) {
            return FormResult::invalid($errors, $old);
        }

        $role = AccountRole::from($roleRaw);

        return FormResult::valid(new AccountInput(
            displayName: $displayName,
            email: $email,
            role: $role,
            isActive: $isActive,
            password: $password !== '' ? $password : null,
        ));
    }

    /**
     * @return array<string, string>
     */
    private function validateFields(
        string $displayName,
        string $email,
        string $roleRaw,
        string $password,
        string $passwordConfirm,
        bool $isNew,
    ): array {
        $errors = [];
        if (!$this->validator->length($displayName, 2, 120)) {
            $errors['display_name'] = 'account.error.name_length';
        }
        if (!$this->validator->email($email, 190)) {
            $errors['email'] = 'account.error.email_invalid';
        }
        if (!$this->validator->enumValue($roleRaw, AccountRole::class)) {
            $errors['role'] = 'account.error.role_invalid';
        }

        $needsPassword = $isNew || $password !== '' || $passwordConfirm !== '';
        if ($needsPassword) {
            if (mb_strlen($password, 'UTF-8') < self::MIN_PASSWORD_LENGTH) {
                $errors['password'] = 'account.error.password_length';
            } elseif (!hash_equals($password, $passwordConfirm)) {
                $errors['password_confirm'] = 'account.error.password_mismatch';
            }
        }

        return $errors;
    }
}
