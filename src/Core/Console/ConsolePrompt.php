<?php

declare(strict_types=1);

namespace App\Core\Console;

use Closure;

/**
 * Saisie au clavier des commandes console, visible ou masquée.
 *
 * Les flux, le système et l'exécution d'une commande sont injectables pour être vérifiés sans terminal.
 */
final class ConsolePrompt
{
    private const string WINDOWS_SCRIPT = '$ProgressPreference="SilentlyContinue";[Console]::OutputEncoding=[Text.Encoding]::UTF8;$p = Read-Host -AsSecureString;'
        . '$b=[Runtime.InteropServices.Marshal]::SecureStringToBSTR($p);'
        . 'try{[Runtime.InteropServices.Marshal]::PtrToStringBSTR($b)}'
        . 'finally{[Runtime.InteropServices.Marshal]::ZeroFreeBSTR($b)}';

    /** @var resource */
    private $input;

    /** @var resource */
    private $output;

    private readonly Closure $shell;

    /**
     * @param resource|null $input
     * @param resource|null $output
     */
    public function __construct(
        $input = null,
        $output = null,
        ?callable $shell = null,
        private readonly bool $isWindows = DIRECTORY_SEPARATOR === '\\',
    ) {
        $this->input = $input ?? STDIN;
        $this->output = $output ?? STDOUT;
        $this->shell = Closure::fromCallable($shell ?? 'shell_exec');
    }

    public function visible(string $label): string
    {
        fwrite($this->output, $label);

        return $this->readLine();
    }

    public function hidden(string $label): string
    {
        fwrite($this->output, $label);

        if ($this->isWindows) {
            $encoded = base64_encode(mb_convert_encoding(self::WINDOWS_SCRIPT, 'UTF-16LE', 'UTF-8'));
            $result = ($this->shell)('powershell -NoProfile -EncodedCommand ' . $encoded);
            $line = is_string($result) ? rtrim($result, "\r\n") : '';
        } else {
            ($this->shell)('stty -echo');
            $line = $this->readLine();
            ($this->shell)('stty echo');
        }

        fwrite($this->output, PHP_EOL);

        return $line;
    }

    private function readLine(): string
    {
        $line = fgets($this->input);

        return $line === false ? '' : rtrim($line, "\r\n");
    }
}
