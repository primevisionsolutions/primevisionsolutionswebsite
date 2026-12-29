<?php

declare(strict_types=1);

namespace App\Core\Log;

/**
 * Écrit les journaux techniques quotidiens dans var/log avec rétention de 14 jours.
 */
final class Logger
{
    private const int RETENTION_DAYS = 14;

    public function __construct(
        private readonly string $logDir,
    ) {
    }

    /**
     * @param array<string, scalar|null> $context
     */
    public function info(string $message, array $context = []): void
    {
        $this->write('INFO', $message, $context);
    }

    /**
     * @param array<string, scalar|null> $context
     */
    public function warning(string $message, array $context = []): void
    {
        $this->write('WARNING', $message, $context);
    }

    /**
     * @param array<string, scalar|null> $context
     */
    public function error(string $message, array $context = []): void
    {
        $this->write('ERROR', $message, $context);
    }

    /**
     * @param array<string, scalar|null> $context
     */
    private function write(string $level, string $message, array $context): void
    {
        if (!is_dir($this->logDir)) {
            mkdir($this->logDir, 0750, true);
        }

        $date = gmdate('Y-m-d');
        $file = rtrim($this->logDir, '/\\') . DIRECTORY_SEPARATOR . 'app-' . $date . '.log';
        $entry = [
            'time' => gmdate('c'),
            'level' => $level,
            'message' => $message,
        ];
        if ($context !== []) {
            $entry['context'] = $context;
        }

        $line = json_encode($entry, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL;
        file_put_contents($file, $line, FILE_APPEND | LOCK_EX);

        if (random_int(1, 100) === 1) {
            $this->prune();
        }
    }

    private function prune(): void
    {
        $cutoff = time() - (self::RETENTION_DAYS * 86400);
        $files = glob(rtrim($this->logDir, '/\\') . '/app-*.log') ?: [];
        foreach ($files as $file) {
            $modified = filemtime($file);
            if ($modified !== false && $modified < $cutoff) {
                unlink($file);
            }
        }
    }
}
