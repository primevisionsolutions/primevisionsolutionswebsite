<?php

declare(strict_types=1);

namespace App\Tests\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Vérifie l'absence de SQL hors Core/Repository et les frontières entre modules.
 */
final class ModuleBoundariesTest extends TestCase
{
    /** @var list<string> */
    private const array ALLOWED_CROSS_MODULE_LAYERS = ['Contract', 'Enum', 'Entity', 'Dto'];

    public function testNoSqlOutsideCoreAndRepository(): void
    {
        $root = str_replace('\\', '/', dirname(__DIR__, 2));
        $violations = [];

        foreach ($this->phpFiles($root . '/src') as $path) {
            $normalizedPath = str_replace('\\', '/', $path);
            $relative = ltrim(str_replace($root, '', $normalizedPath), '/');
            if (str_starts_with($relative, 'src/Core/') || str_contains($relative, '/Repository/')) {
                continue;
            }

            $source = (string) file_get_contents($path);
            $tokens = token_get_all($source);
            $count = count($tokens);
            for ($i = 0; $i < $count; $i++) {
                $token = $tokens[$i];
                if (!is_array($token)) {
                    continue;
                }
                [$id, $text, $line] = $token;
                if ($id === T_NAME_FULLY_QUALIFIED || $id === T_NAME_QUALIFIED) {
                    if ($text === 'PDO' || $text === '\\PDO') {
                        $violations[] = sprintf('%s:%d : référence PDO directe (%s)', $relative, $line, $text);
                    }
                }
                if ($id === T_OBJECT_OPERATOR && isset($tokens[$i + 1]) && is_array($tokens[$i + 1]) && $tokens[$i + 1][0] === T_STRING) {
                    $method = $tokens[$i + 1][1];
                    if (in_array($method, ['fetchOne', 'fetchAll', 'execute', 'prepare', 'query', 'exec'], true)) {
                        // Seuls les appels sur PDO/Database sont visés ; vérifier la présence de Database ou PDO dans le fichier.
                        if (str_contains($source, 'Database') || str_contains($source, 'PDO')) {
                            $violations[] = sprintf('%s:%d : appel SQL potentiel ->%s()', $relative, $line, $method);
                        }
                    }
                }
                if ($id === T_CONSTANT_ENCAPSED_STRING) {
                    $unquoted = trim($text, "'\"");
                    if (preg_match('/^\s*(SELECT\s+.+\s+FROM|INSERT\s+INTO\s+\w+|UPDATE\s+\w+\s+SET|DELETE\s+FROM\s+\w+)/is', $unquoted) === 1) {
                        $violations[] = sprintf('%s:%d : requête SQL détectée', $relative, $line);
                    }
                }
            }
        }

        self::assertSame([], $violations, implode("\n", $violations));
    }

    public function testModulesDependOnlyOnAllowedLayers(): void
    {
        $root = dirname(__DIR__, 2);
        $violations = [];

        foreach ($this->phpFiles($root . '/src') as $path) {
            $relative = str_replace('\\', '/', str_replace($root . DIRECTORY_SEPARATOR, '', $path));
            if (preg_match('#^src/([^/]+)/#', $relative, $m) !== 1) {
                continue;
            }
            $currentModule = $m[1];
            $source = (string) file_get_contents($path);

            if (preg_match_all('/^use\s+(App\\\\([^\\\\;]+)\\\\([^;]+));/m', $source, $matches, PREG_SET_ORDER) === false) {
                continue;
            }

            foreach ($matches as $match) {
                $fqcn = $match[1];
                $targetModule = $match[2];
                $rest = $match[3];

                if ($targetModule === $currentModule) {
                    continue;
                }

                if ($currentModule === 'Core') {
                    $violations[] = sprintf('%s : Core ne doit dépendre d\'aucun module (%s)', $relative, $fqcn);
                    continue;
                }

                if ($currentModule === 'Shared' && $targetModule !== 'Core') {
                    $violations[] = sprintf('%s : Shared ne doit dépendre que de Core (%s)', $relative, $fqcn);
                    continue;
                }

                if ($targetModule === 'Core' || $targetModule === 'Shared') {
                    continue;
                }

                $firstSegment = explode('\\', $rest)[0];
                if (!in_array($firstSegment, self::ALLOWED_CROSS_MODULE_LAYERS, true)) {
                    $violations[] = sprintf('%s : import interne interdit vers %s', $relative, $fqcn);
                }
            }
        }

        self::assertSame([], $violations, implode("\n", $violations));
    }

    /**
     * @return list<string>
     */
    private function phpFiles(string $dir): array
    {
        $files = [];
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $files[] = $file->getPathname();
            }
        }
        sort($files);

        return $files;
    }
}
