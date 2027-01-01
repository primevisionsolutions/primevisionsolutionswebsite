<?php

declare(strict_types=1);

namespace App\Tests\Functional\Account;

use App\Account\Command\CreateAccountCommand;
use App\Account\Security\PasswordHasher;
use App\Core\Console\ConsoleOutput;
use App\Core\Console\ConsolePrompt;
use App\Core\Validation\Validator;

final class CreateAccountCommandTest extends AccountTestCase
{
    /** @return resource */
    private function memory(string $content = '')
    {
        $stream = fopen('php://memory', 'w+');
        self::assertNotFalse($stream);
        fwrite($stream, $content);
        rewind($stream);

        return $stream;
    }

    /**
     * @param list<string> $answers
     */
    private function run_(array $answers): int
    {
        // Système non Windows : le mot de passe est lu sur le même flux, sans écho.
        $prompt = new ConsolePrompt($this->memory(implode("\n", $answers)), $this->memory(), static fn (string $c): ?string => null, false);
        $command = new CreateAccountCommand($this->accounts, new PasswordHasher(), new Validator(), $prompt);

        return $command->run([], new ConsoleOutput());
    }

    public function testDescription(): void
    {
        $command = new CreateAccountCommand($this->accounts, new PasswordHasher(), new Validator());
        self::assertSame('app:account:create', $command->name());
        self::assertNotSame('', $command->description());
    }

    public function testRefusedAnswers(): void
    {
        $existing = $this->makeAccount();
        $email = 'cli_' . bin2hex(random_bytes(4)) . '@example.invalid';

        self::assertSame(1, $this->run_(['pas-une-adresse']));
        self::assertSame(1, $this->run_([$existing->email]));
        self::assertSame(1, $this->run_([$email, 'A']));
        self::assertSame(1, $this->run_([$email, 'Nom Valide', 'roi']));
        self::assertSame(1, $this->run_([$email, 'Nom Valide', '', 'court']));
        self::assertSame(1, $this->run_([$email, 'Nom Valide', 'editor', self::PASSWORD, 'différent']));
        self::assertNull($this->accounts->findByEmail($email));
    }

    public function testCreatesAnAccount(): void
    {
        $email = 'cli_' . bin2hex(random_bytes(4)) . '@example.invalid';
        self::assertSame(0, $this->run_([$email, 'Nom Valide', '', self::PASSWORD, self::PASSWORD]));
        $created = $this->accounts->findByEmail($email);
        self::assertNotNull($created);
        $this->track($created->id);
    }

    public function testHiddenInputOnWindowsGoesThroughPowershell(): void
    {
        $commands = [];
        $shell = function (string $command) use (&$commands): string {
            $commands[] = $command;

            return "secret\r\n";
        };
        $prompt = new ConsolePrompt($this->memory(), $this->memory(), $shell, true);

        self::assertSame('secret', $prompt->hidden('Mot de passe : '));
        self::assertStringStartsWith('powershell -NoProfile -EncodedCommand ', $commands[0]);
        self::assertSame('', (new ConsolePrompt($this->memory(), $this->memory(), static fn (): ?string => null, true))->hidden('?'));
        self::assertSame('', $prompt->visible('?'));
    }
}
