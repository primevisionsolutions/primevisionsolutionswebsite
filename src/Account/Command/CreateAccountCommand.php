<?php

declare(strict_types=1);

namespace App\Account\Command;

use App\Account\Repository\AccountRepository;
use App\Account\Security\PasswordHasher;
use App\Core\Console\CommandInterface;
use App\Core\Console\ConsoleOutput;
use App\Core\Console\ConsolePrompt;
use App\Core\Security\AccountRole;
use App\Core\Validation\Validator;

/**
 * Crée un compte d'administration en ligne de commande avec saisie masquée du mot de passe.
 */
final class CreateAccountCommand implements CommandInterface
{
    private const int MIN_PASSWORD_LENGTH = 12;

    public function __construct(
        private readonly AccountRepository $accountRepository,
        private readonly PasswordHasher $passwordHasher,
        private readonly Validator $validator,
        private readonly ConsolePrompt $prompt = new ConsolePrompt(),
    ) {
    }

    public function name(): string
    {
        return 'app:account:create';
    }

    public function description(): string
    {
        return 'Crée un compte administrateur ou éditeur (saisie masquée du mot de passe).';
    }

    /**
     * @param list<string> $arguments
     */
    public function run(array $arguments, ConsoleOutput $output): int
    {
        $email = mb_strtolower(trim($this->prompt->visible('Adresse e-mail : ')), 'UTF-8');
        if (!$this->validator->email($email, 190)) {
            $output->error('Adresse e-mail invalide.');

            return 1;
        }
        if ($this->accountRepository->findByEmail($email) !== null) {
            $output->error('Un compte existe déjà avec cette adresse e-mail.');

            return 1;
        }

        $displayName = trim($this->prompt->visible('Nom affiché : '));
        if (!$this->validator->length($displayName, 2, 120)) {
            $output->error('Le nom affiché doit contenir entre 2 et 120 caractères.');

            return 1;
        }

        $roleInput = strtolower(trim($this->prompt->visible('Rôle (admin/editor) [admin] : ')));
        $role = AccountRole::tryFrom($roleInput !== '' ? $roleInput : AccountRole::Admin->value);
        if ($role === null) {
            $output->error('Rôle invalide : utilisez « admin » ou « editor ».');

            return 1;
        }

        $password = $this->prompt->hidden('Mot de passe (12 caractères min.) : ');
        if (mb_strlen($password, 'UTF-8') < self::MIN_PASSWORD_LENGTH) {
            $output->error('Le mot de passe doit contenir au moins 12 caractères.');

            return 1;
        }

        $confirm = $this->prompt->hidden('Confirmer le mot de passe : ');
        if (!hash_equals($password, $confirm)) {
            $output->error('Les mots de passe ne correspondent pas.');

            return 1;
        }

        $id = $this->accountRepository->insert($email, $displayName, $this->passwordHasher->hash($password), $role, true);
        $output->info(sprintf('Compte créé (ID #%d, rôle : %s).', $id, $role->value));

        return 0;
    }
}
