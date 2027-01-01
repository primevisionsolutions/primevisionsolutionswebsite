<?php

declare(strict_types=1);

namespace App\Tests\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Vérifie que les gabarits suivent <?= $v->... et ne contiennent ni echo ni print.
 */
final class TemplatesSecurityTest extends TestCase
{
    public function testTemplatesUseOnlyViewHelperEchoTagAndNeverEchoOrPrint(): void
    {
        $root = dirname(__DIR__, 2);
        $templatesDir = $root . '/templates';
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($templatesDir));

        $violations = [];
        $fileCount = 0;

        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            if (!$file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }
            $fileCount++;
            $path = $file->getPathname();
            $relative = str_replace($root . DIRECTORY_SEPARATOR, '', $path);
            $source = file_get_contents($path);
            if ($source === false) {
                $violations[] = sprintf('%s : lecture impossible', $relative);
                continue;
            }

            $tokens = token_get_all($source);
            $count = count($tokens);
            for ($i = 0; $i < $count; $i++) {
                $token = $tokens[$i];
                if (!is_array($token)) {
                    continue;
                }

                [$id, $text, $line] = $token;
                if ($id === T_ECHO) {
                    $violations[] = sprintf('%s:%d : usage interdit de echo', $relative, $line);
                    continue;
                }
                if ($id === T_PRINT) {
                    $violations[] = sprintf('%s:%d : usage interdit de print', $relative, $line);
                    continue;
                }
                if ($id === T_OPEN_TAG_WITH_ECHO) {
                    $next = $this->nextSignificantTokens($tokens, $i + 1, 2);
                    $isValid = count($next) === 2
                        && is_array($next[0]) && $next[0][0] === T_VARIABLE && $next[0][1] === '$v'
                        && is_array($next[1]) && $next[1][0] === T_OBJECT_OPERATOR;
                    if (!$isValid) {
                        $violations[] = sprintf('%s:%d : <?= non suivi de $v->', $relative, $line);
                    }
                }
            }
        }

        self::assertGreaterThan(0, $fileCount, 'Aucun gabarit trouvé.');
        self::assertSame([], $violations, implode("\n", $violations));
    }

    /**
     * @param list<array{0: int, 1: string, 2: int}|string> $tokens
     * @return list<array{0: int, 1: string, 2: int}|string>
     */
    private function nextSignificantTokens(array $tokens, int $start, int $needed): array
    {
        $found = [];
        $count = count($tokens);
        for ($i = $start; $i < $count && count($found) < $needed; $i++) {
            $tok = $tokens[$i];
            if (is_array($tok) && in_array($tok[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }
            $found[] = $tok;
        }

        return $found;
    }
}
