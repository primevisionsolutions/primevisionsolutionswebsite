<?php

declare(strict_types=1);

namespace App\View;

use InvalidArgumentException;

/**
 * Rendu des vues PHP (resources/views) dans une portée isolée.
 *
 * Une vue ne voit que les variables qui lui sont transmises : les données partagées (catalogue, coordonnées,
 * réseaux sociaux…) puis celles du contrôleur. Plus aucune page n'est exécutée dans la portée globale.
 */
final class ViewRenderer
{
    /**
     * @param array<string, mixed> $shared données communes à toutes les vues
     */
    public function __construct(
        private readonly string $viewsPath,
        private readonly array $shared,
    ) {
    }

    public function path(string $view): string
    {
        if (!preg_match('#^[a-z0-9_-]+(/[a-z0-9_-]+)*$#', $view)) {
            throw new InvalidArgumentException(sprintf('Nom de vue invalide : « %s ».', $view));
        }

        return $this->viewsPath.'/'.$view.'.php';
    }

    public function exists(string $view): bool
    {
        return is_file($this->path($view));
    }

    /**
     * @param array<string, mixed> $data
     */
    public function render(string $view, array $data = []): string
    {
        $file = $this->path($view);
        $level = ob_get_level();
        ob_start();
        try {
            (static function (string $__file, array $__vars): void {
                extract($__vars, EXTR_SKIP);
                include $__file;
            })($file, $data + $this->shared);
        } catch (\Throwable $e) {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
            throw $e;
        }

        return (string) ob_get_clean();
    }
}
