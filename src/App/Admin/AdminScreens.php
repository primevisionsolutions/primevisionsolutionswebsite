<?php

declare(strict_types=1);

namespace App\Admin;

/**
 * Écrans de l'administration (/admin/<écran>.php). Leur code est rangé dans resources/admin/, hors de la
 * racine web : seul un écran de cette liste peut être exécuté.
 */
final class AdminScreens
{
    public const SCREENS = [
        'index', 'login', 'logout', 'setup', 'security', 'settings', 'users',
        'articles', 'pages', 'realisations', 'clients', 'equipe', 'careers',
        'catalog', 'texts', 'languages', 'maillage', 'contact-requests', 'newsletter',
    ];

    public function __construct(private readonly string $screensPath) {}

    /** Chemin du script de l'écran, ou null si l'écran est inconnu. */
    public function path(string $screen): ?string
    {
        if (!in_array($screen, self::SCREENS, true)) {
            return null;
        }
        $file = $this->screensPath.'/'.$screen.'.php';

        return is_file($file) ? $file : null;
    }
}
