<?php

declare(strict_types=1);

namespace App\Tests\Support;

use Closure;

/**
 * Remplace, le temps d'un test, une fonction PHP appelée sans « \ » depuis un espace de noms du site.
 *
 * PHP cherche d'abord la fonction dans l'espace de noms appelant : on y déclare un relais qui appelle la
 * vraie fonction tant qu'aucun test ne la remplace. Le code du site n'est pas modifié.
 */
final class Fakes
{
    /** Fonctions interceptables, par espace de noms. Les relais doivent exister avant le premier appel. */
    private const array INTERCEPTED = [
        'App\\Core\\Http' => ['is_uploaded_file', 'curl_init', 'curl_setopt_array', 'curl_exec', 'curl_errno', 'curl_getinfo'],
        'App\\Core\\Config' => ['file'],
        'App\\Shared\\Security' => ['gethostbynamel', 'dns_get_record'],
        'App\\SiteAudit\\Http' => ['function_exists', 'curl_init', 'curl_setopt_array', 'curl_setopt', 'curl_exec', 'curl_errno', 'curl_getinfo'],
        'App\\Career\\Service' => ['move_uploaded_file', 'finfo_open', 'fopen', 'fread', 'mkdir', 'unlink', 'file_exists', 'class_exists'],
        'App\\Newsletter\\Service' => ['random_bytes'],
        'App\\Shared\\Export' => ['fopen'],
        'App\\Chatbot\\Service' => ['time'],
    ];

    /** @var array<string, Closure> */
    private static array $overrides = [];

    public static function declare(): void
    {
        // Relais écrit à part : les résultats reviennent par référence.
        if (!function_exists('App\\Core\\Routing\\preg_match_all')) {
            eval('namespace App\\Core\\Routing; function preg_match_all(string $p, string $s, mixed &$m = null, int $f = 0): int|false {'
                . ' return \\' . self::class . '::isSet("preg_match_all") ? false : \\preg_match_all($p, $s, $m, $f); }');
        }

        foreach (self::INTERCEPTED as $namespace => $functions) {
            foreach ($functions as $function) {
                if (function_exists($namespace . '\\' . $function)) {
                    continue;
                }
                eval(sprintf(
                    'namespace %s; function %s(mixed ...$args): mixed { return \\%s::call(%s, %s, $args); }',
                    $namespace,
                    $function,
                    self::class,
                    var_export($namespace . '\\' . $function, true),
                    var_export($function, true),
                ));
            }
        }
    }

    public static function set(string $name, Closure $replacement): void
    {
        self::$overrides[$name] = $replacement;
    }

    public static function isSet(string $name): bool
    {
        return isset(self::$overrides[$name]);
    }

    public static function reset(): void
    {
        self::$overrides = [];
    }

    /** Considère tout fichier existant comme un envoi HTTP, et le déplace par copie. */
    public static function acceptUploads(): void
    {
        self::set('App\\Core\\Http\\is_uploaded_file', static fn (string $path): bool => is_file($path));
        self::set('App\\Career\\Service\\move_uploaded_file', static fn (string $from, string $to): bool => copy($from, $to));
    }

    /**
     * @param list<mixed> $args
     */
    public static function call(string $name, string $function, array $args): mixed
    {
        $target = self::$overrides[$name] ?? $function;

        return $target(...$args);
    }
}
