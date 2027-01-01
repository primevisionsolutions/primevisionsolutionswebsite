<?php

declare(strict_types=1);

namespace App\Account\Command;

use App\Account\Repository\AccountRepository;
use App\Account\Security\PasswordHasher;
use App\Core\Console\CommandInterface;
use App\Core\Console\ConsoleOutput;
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
        $email = mb_strtolower(trim($this->prompt('Adresse e-mail : ')), 'UTF-8');
        if (!$this->validator->email($email, 190)) {
            $output->error('Adresse e-mail invalide.');

            return 1;
        }
        if ($this->accountRepository->findByEmail($email) !== null) {
            $output->error('Un compte existe déjà avec cette adresse e-mail.');

            return 1;
        }

        $displayName = trim($this->prompt('Nom affiché : '));
        if (!$this->validator->length($displayName, 2, 120)) {
            $output->error('Le nom affiché doit contenir entre 2 et 120 caractères.');

            return 1;
        }

        $roleInput = strtolower(trim($this->prompt('Rôle (admin/editor) [admin] : ')));
        $role = AccountRole::tryFrom($roleInput !== '' ? $roleInput : AccountRole::Admin->value);
        if ($role === null) {
            $output->error('Rôle invalide : utilisez « admin » ou « editor ».');

            return 1;
        }

        $password = $this->promptHidden('Mot de passe (12 caractères min.) : ');
        if (mb_strlen($password, 'UTF-8') < self::MIN_PASSWORD_LENGTH) {
            $output->error('Le mot de passe doit contenir au moins 12 caractères.');

            return 1;
        }

        $confirm = $this->promptHidden('Confirmer le mot de passe : ');
        if (!hash_equals($password, $confirm)) {
            $output->error('Les mots de passe ne correspondent pas.');

            return 1;
        }

        $id = $this->accountRepository->insert($email, $displayName, $this->passwordHasher->hash($password), $role, true);
        $output->info(sprintf('Compte créé (ID #%d, rôle : %s).', $id, $role->value));

        return 0;
    }

    private function prompt(string $label): string
    {
        fwrite(STDOUT, $label);
        $line = fgets(STDIN);

        return $line === false ? '' : rtrim($line, "\r\n");
    }

    private function promptHidden(string $label): string
    {
        if (DIRECTORY_SEPARATOR === '\\') {
            fwrite(STDOUT, $label);
            $script = '$ProgressPreference="SilentlyContinue";[Console]::OutputEncoding=[Text.Encoding]::UTF8;$p = Read-Host -AsSecureString;'
                . '$b=[Runtime.InteropServices.Marshal]::SecureStringToBSTR($p);'
                . 'try{[Runtime.InteropServices.Marshal]::PtrToStringBSTR($b)}'
                . 'finally{[Runtime.InteropServices.Marshal]::ZeroFreeBSTR($b)}';
            $encoded = base64_encode(mb_convert_encoding($script, 'UTF-16LE', 'UTF-8'));
            $result = shell_exec('powershell -NoProfile -EncodedCommand ' . $encoded);
            fwrite(STDOUT, PHP_EOL);

            return is_string($result) ? rtrim($result, "\r\n") : '';
        }

        fwrite(STDOUT, $label);
        shell_exec('stty -echo');
        $line = fgets(STDIN);
        shell_exec('stty echo');
        fwrite(STDOUT, PHP_EOL);

        return $line === false ? '' : rtrim($line, "\r\n");
    }
}
