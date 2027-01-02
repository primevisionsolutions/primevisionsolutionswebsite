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

    private const string SQL_PATTERN = '/^(SELECT\s+.+\s+FROM\s+\S+|INSERT\s+INTO\s+\S+|UPDATE\s+\S+\s+SET\s+|DELETE\s+FROM\s+\S+)/is';

    /** @var list<string> */
    private const array SQL_METHODS = ['fetchOne', 'fetchAll', 'execute', 'prepare', 'query', 'exec'];

    public function testNoSqlOutsideCoreAndRepository(): void
    {
        $root = str_replace('\\', '/', dirname(__DIR__, 2));
        $violations = [];
        $examined = 0;

        foreach ($this->phpFiles($root . '/src') as $path) {
            $relative = ltrim(str_replace($root, '', str_replace('\\', '/', $path)), '/');
            if (str_starts_with($relative, 'src/Core/') || str_contains($relative, '/Repository/')) {
                continue;
            }
            $examined++;
            $source = (string) file_get_contents($path);
            array_push($violations, ...$this->findSqlViolations($source, $relative));
        }

        self::assertGreaterThan(0, $examined, 'Aucun fichier analysé pour le contrôle SQL.');
        self::assertSame([], $violations, implode("\n", $violations));
    }

    public function testModulesDependOnlyOnAllowedLayers(): void
    {
        $result = $this->scanModuleDependencyViolations(dirname(__DIR__, 2));

        self::assertGreaterThan(0, $result['examined'], 'Aucun fichier analysé pour le contrôle des frontières.');
        self::assertSame([], $result['violations'], implode("\n", $result['violations']));
    }

    public function testRealTemporaryOffendingFileInSrcIsDetected(): void
    {
        $root = dirname(__DIR__, 2);
        $probePath = $root . '/src/Blog/_TempBoundaryProbe.php';
        $code = "<?php\n\ndeclare(strict_types=1);\n\nnamespace App\\Blog;\n\nfinal class _TempBoundaryProbe\n{\n    public function run(): void\n    {\n        new \\App\\Account\\Repository\\AccountRepository();\n    }\n}\n";
        file_put_contents($probePath, $code);

        try {
            $result = $this->scanModuleDependencyViolations($root);
        } finally {
            @unlink($probePath);
        }

        self::assertGreaterThan(0, $result['examined']);
        $matched = array_filter(
            $result['violations'],
            static fn (string $v): bool => str_contains($v, '_TempBoundaryProbe.php') && str_contains($v, 'App\\Account\\Repository\\AccountRepository'),
        );
        self::assertNotEmpty($matched, 'Le fichier temporaire fautif dans src/ n’a pas été détecté.');
    }

    /**
     * @return array{examined: int, violations: list<string>}
     */
    private function scanModuleDependencyViolations(string $projectRoot): array
    {
        $root = rtrim(str_replace('\\', '/', $projectRoot), '/');
        $violations = [];
        $examined = 0;

        foreach ($this->phpFiles($root . '/src') as $path) {
            $relative = ltrim(str_replace($root, '', str_replace('\\', '/', $path)), '/');
            if (preg_match('#^src/([^/]+)/#', $relative, $m) !== 1) {
                continue;
            }
            $examined++;
            $source = (string) file_get_contents($path);
            array_push($violations, ...$this->findDependencyViolations($source, $m[1], $relative));
        }

        return ['examined' => $examined, 'violations' => $violations];
    }

    public function testBoundaryDetectorsCatchHeredocInterpolatedSqlPdoAndFqcn(): void
    {
        $heredoc = "<?php\n\$q = <<<SQL\nSELECT id FROM account\nSQL;\n";
        $interpolated = "<?php\n\$t = 'account';\n\$q = \"SELECT * FROM \$t\";\n";
        $pdo = "<?php\nuse PDO;\n\$db = new PDO('mysql:host=127.0.0.1');\n";
        $fqcn = "<?php\nnamespace App\\Blog\\Service;\nnew \\App\\Account\\Repository\\AccountRepository();\n";

        self::assertNotEmpty($this->findSqlViolations($heredoc, 'fixture-heredoc.php'), 'Heredoc SQL non détecté.');
        self::assertNotEmpty($this->findSqlViolations($interpolated, 'fixture-interp.php'), 'SQL interpolé non détecté.');
        self::assertNotEmpty($this->findSqlViolations($pdo, 'fixture-pdo.php'), 'use PDO / new PDO non détecté.');
        self::assertNotEmpty($this->findDependencyViolations($fqcn, 'Blog', 'fixture-fqcn.php'), 'FQCN inter-modules sans use non détecté.');
    }

    /**
     * @return list<string>
     */
    private function findSqlViolations(string $source, string $relative): array
    {
        $tokens = token_get_all($source);
        $count = count($tokens);
        $violations = [];
        $hasDbMention = str_contains($source, 'Database') || preg_match('/\bPDO\b/i', $source) === 1;
        $inString = false;
        $buffer = '';
        $bufferLine = 0;

        for ($i = 0; $i < $count; $i++) {
            $token = $tokens[$i];
            if (!is_array($token)) {
                if ($token === '"') {
                    if ($inString) {
                        $this->recordSqlMatch($buffer, $relative, $bufferLine, $violations);
                        $inString = false;
                        $buffer = '';
                        $bufferLine = 0;
                    } else {
                        $inString = true;
                        $buffer = '';
                        $bufferLine = 0;
                    }
                }
                continue;
            }
            [$id, $text, $line] = $token;
            if ($id === T_START_HEREDOC) {
                $inString = true;
                $buffer = '';
                $bufferLine = $line;
                continue;
            }
            if ($id === T_END_HEREDOC) {
                $this->recordSqlMatch($buffer, $relative, $bufferLine, $violations);
                $inString = false;
                $buffer = '';
                continue;
            }
            if ($inString) {
                $bufferLine = $bufferLine === 0 ? $line : $bufferLine;
                $buffer .= $id === T_ENCAPSED_AND_WHITESPACE ? $text : ($id === T_VARIABLE ? 'VAR' : '');
                continue;
            }
            if ($id === T_CONSTANT_ENCAPSED_STRING) {
                $this->recordSqlMatch(trim($text, "'\""), $relative, $line, $violations);
            } elseif ($this->isPdoToken($tokens, $i)) {
                $violations[] = sprintf('%s:%d : référence PDO directe (%s)', $relative, $line, $text);
            } elseif ($hasDbMention && $this->isSqlMethodCall($tokens, $i)) {
                $violations[] = sprintf('%s:%d : appel SQL potentiel ->%s()', $relative, $line, $tokens[$i + 1][1]);
            }
        }

        return $violations;
    }

    /**
     * @param list<array{int, string, int}|string> $tokens
     */
    private function isPdoToken(array $tokens, int $index): bool
    {
        $token = $tokens[$index];
        if (!is_array($token)) {
            return false;
        }
        [$id, $text] = $token;
        if (($id === T_NAME_FULLY_QUALIFIED || $id === T_NAME_QUALIFIED) && strcasecmp(ltrim($text, '\\'), 'PDO') === 0) {
            return true;
        }
        if ($id !== T_STRING || strcasecmp($text, 'PDO') !== 0) {
            return false;
        }
        $prev = $this->previousSignificantToken($tokens, $index);

        return !is_array($prev) || !in_array($prev[0], [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_FUNCTION, T_CONST, T_DOUBLE_COLON], true);
    }

    /**
     * @param list<array{int, string, int}|string> $tokens
     */
    private function isSqlMethodCall(array $tokens, int $index): bool
    {
        $token = $tokens[$index];
        $next = $tokens[$index + 1] ?? null;

        return is_array($token)
            && $token[0] === T_OBJECT_OPERATOR
            && is_array($next)
            && $next[0] === T_STRING
            && in_array($next[1], self::SQL_METHODS, true);
    }

    /**
     * @param list<array{int, string, int}|string> $tokens
     * @return array{int, string, int}|string|null
     */
    private function previousSignificantToken(array $tokens, int $index): array|string|null
    {
        for ($j = $index - 1; $j >= 0; $j--) {
            $t = $tokens[$j];
            if (is_array($t) && in_array($t[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }

            return $t;
        }

        return null;
    }

    /**
     * @param list<string> $violations
     */
    private function recordSqlMatch(string $text, string $relative, int $line, array &$violations): void
    {
        if (preg_match(self::SQL_PATTERN, ltrim($text)) === 1) {
            $violations[] = sprintf('%s:%d : requête SQL détectée', $relative, $line);
        }
    }

    /**
     * @return list<string>
     */
    private function findDependencyViolations(string $source, string $currentModule, string $relative): array
    {
        $tokens = token_get_all($source);
        $violations = [];

        for ($i = 0, $count = count($tokens); $i < $count; $i++) {
            $token = $tokens[$i];
            if (!is_array($token) || !in_array($token[0], [T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED], true)) {
                continue;
            }
            $prev = $this->previousSignificantToken($tokens, $i);
            if (is_array($prev) && $prev[0] === T_NAMESPACE) {
                continue;
            }
            $fqcn = ltrim($token[1], '\\');
            $error = $this->checkModuleImport($fqcn, $currentModule, $relative, $token[2]);
            if ($error !== null) {
                $violations[] = $error;
            }
        }

        return $violations;
    }

    private function checkModuleImport(string $fqcn, string $currentModule, string $relative, int $line): ?string
    {
        if (!str_starts_with($fqcn, 'App\\')) {
            return null;
        }
        $parts = explode('\\', $fqcn);
        if (count($parts) < 3) {
            return null;
        }
        $targetModule = $parts[1];
        $firstSegment = $parts[2];

        if ($targetModule === $currentModule) {
            return null;
        }
        if ($currentModule === 'Core') {
            return sprintf('%s:%d : Core ne doit dépendre d\'aucun module (%s)', $relative, $line, $fqcn);
        }
        if ($currentModule === 'Shared' && $targetModule !== 'Core') {
            return sprintf('%s:%d : Shared ne doit dépendre que de Core (%s)', $relative, $line, $fqcn);
        }
        if ($targetModule === 'Core' || $targetModule === 'Shared' || in_array($firstSegment, self::ALLOWED_CROSS_MODULE_LAYERS, true)) {
            return null;
        }

        return sprintf('%s:%d : dépendance interne interdite vers %s', $relative, $line, $fqcn);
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
