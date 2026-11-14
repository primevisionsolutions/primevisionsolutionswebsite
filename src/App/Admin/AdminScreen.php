<?php

declare(strict_types=1);

namespace App\Admin;

use App\Http\Request;
use App\Http\Response;
use App\View\ViewRenderer;

/**
 * Écran de l'administration : contrôle d'accès, traitement (process) puis affichage de la vue
 * resources/views/<VIEW>.php avec les variables retournées par le traitement.
 */
abstract class AdminScreen
{
    protected const ACCESS_PUBLIC = 'public';
    protected const ACCESS_LOGIN = 'login';
    protected const ACCESS_SUPER_ADMIN = 'super_admin';

    /** Niveau d'accès requis. */
    protected const ACCESS = self::ACCESS_LOGIN;

    /** Vue affichée après le traitement. */
    protected const VIEW = '';

    /**
     * @param array<string, mixed> $site données du site préparées par src/bootstrap.php (catalogue, coordonnées…)
     */
    public function __construct(
        protected readonly ViewRenderer $views,
        protected readonly array $site,
        private readonly string $basePath,
    ) {}

    public function handle(Request $request): Response
    {
        if (static::ACCESS === self::ACCESS_SUPER_ADMIN) {
            need_super_admin();
        } elseif (static::ACCESS === self::ACCESS_LOGIN) {
            need_login();
        }

        $result = $this->process($request);
        if ($result instanceof Response) {
            return $result;
        }
        $body = $this->views->render(static::VIEW, $result);
        $status = http_response_code();

        return new Response($body, is_int($status) ? $status : 200);
    }

    /**
     * Traitement de l'écran : réponse (redirection, fichier…) ou variables transmises à la vue.
     *
     * @return Response|array<string, mixed>
     */
    abstract protected function process(Request $request): Response|array;

    /** Redirection (équivalent de go()) : chemin du site ou adresse complète. */
    protected function redirect(string $location): Response
    {
        return new Response('', 302, ['Location' => (str_starts_with($location, '/') ? $this->basePath : '').$location]);
    }
}
