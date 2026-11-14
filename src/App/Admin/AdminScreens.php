<?php

declare(strict_types=1);

namespace App\Admin;

/**
 * Écrans de l'administration (/admin/<écran>.php) et leur contrôleur App\Admin\Screen\<Écran>Screen.
 * Seul un écran de cette liste peut être exécuté.
 */
final class AdminScreens
{
    public const SCREENS = [
        'index', 'login', 'logout', 'setup', 'security', 'settings', 'users',
        'articles', 'pages', 'realisations', 'clients', 'equipe', 'careers',
        'catalog', 'texts', 'languages', 'maillage', 'contact-requests', 'newsletter',
    ];

    /**
     * Classe du contrôleur de l'écran, ou null si l'écran est inconnu.
     *
     * @return class-string<AdminScreen>|null
     */
    public function controller(string $screen): ?string
    {
        if (!in_array($screen, self::SCREENS, true)) {
            return null;
        }
        $class = __NAMESPACE__.'\\Screen\\'.str_replace(' ', '', ucwords(str_replace('-', ' ', $screen))).'Screen';

        return class_exists($class) && is_subclass_of($class, AdminScreen::class) ? $class : null;
    }
}
