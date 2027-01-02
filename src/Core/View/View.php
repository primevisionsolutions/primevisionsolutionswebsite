<?php

declare(strict_types=1);

namespace App\Core\View;

use App\Core\Routing\UrlGenerator;
use App\Core\Security\CsrfTokens;
use BadMethodCallException;
use Closure;
use RuntimeException;
use Throwable;

/**
 * Moteur de gabarits PHP exposant uniquement des méthodes sûres via l'objet $v.
 */
final class View
{
    private ?string $layoutName = null;

    /** @var array<string, mixed> */
    private array $layoutData = [];

    /** @var array<string, string> */
    private array $blocks = [];

    private ?string $currentBlock = null;

    /**
     * @param array<string, Closure> $helpers
     */
    public function __construct(
        private readonly string $templatesDir,
        private readonly UrlGenerator $urls,
        private readonly CsrfTokens $csrfTokens,
        private readonly string $env,
        private readonly string $release,
        private readonly string $nonce,
        private readonly array $helpers = [],
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public function render(string $template, array $data = []): string
    {
        $content = $this->renderFile($template, $data);
        if ($this->layoutName === null) {
            return $content;
        }

        $layout = $this->layoutName;
        $layoutData = $this->layoutData;
        $this->layoutName = null;
        $this->layoutData = [];
        if (!isset($this->blocks['content'])) {
            $this->blocks['content'] = $content;
        }

        return $this->renderFile($layout, $layoutData);
    }

    public function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public function attr(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * @param array<string, mixed> $data
     */
    public function layout(string $name, array $data = []): void
    {
        $this->layoutName = $name;
        $this->layoutData = $data;
    }

    public function start(string $name): void
    {
        if ($this->currentBlock !== null) {
            throw new RuntimeException('Une zone de gabarit est déjà ouverte.');
        }
        $this->currentBlock = $name;
        ob_start();
    }

    public function stop(): void
    {
        if ($this->currentBlock === null) {
            throw new RuntimeException('Aucune zone de gabarit n\'est ouverte.');
        }
        $this->blocks[$this->currentBlock] = (string) ob_get_clean();
        $this->currentBlock = null;
    }

    public function block(string $name): string
    {
        return $this->blocks[$name] ?? '';
    }

    /**
     * @param array<string, mixed> $data
     */
    public function partial(string $name, array $data = []): string
    {
        return $this->renderFile($name, $data);
    }

    /**
     * @param array<string, string|int> $params
     */
    public function path(string $routeName, array $params = []): string
    {
        return $this->e($this->urls->path($routeName, $params));
    }

    public function asset(string $relativePath): string
    {
        $clean = ltrim($relativePath, '/');
        if ($this->env === 'production' && $this->release !== '') {
            $safeRelease = preg_replace('/[^a-zA-Z0-9._-]/', '', $this->release) ?? '';
            if ($safeRelease !== '') {
                return $this->e('/assets/v' . $safeRelease . '/' . $clean);
            }
        }

        return $this->e('/assets/' . $clean);
    }

    public function csrf(string $form): string
    {
        $token = $this->csrfTokens->token($form);

        return sprintf(
            '<input type="hidden" name="_form" value="%s"><input type="hidden" name="_token" value="%s">',
            $this->attr($form),
            $this->attr($token),
        );
    }

    public function nonce(): string
    {
        return $this->attr($this->nonce);
    }

    /**
     * @param list<mixed> $arguments
     */
    public function __call(string $name, array $arguments): mixed
    {
        if (!isset($this->helpers[$name])) {
            throw new BadMethodCallException(sprintf('Fonction de vue inconnue : %s', $name));
        }

        return ($this->helpers[$name])(...$arguments);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function renderFile(string $template, array $data): string
    {
        $clean = ltrim(str_replace('..', '', $template), '/');
        $file = rtrim($this->templatesDir, '/\\') . DIRECTORY_SEPARATOR . $clean . '.html.php';
        if (!is_file($file)) {
            throw new RuntimeException(sprintf('Gabarit introuvable : %s', $clean));
        }

        $initialLevel = ob_get_level();
        ob_start();
        try {
            (static function (View $v, string $__templateFile, array $__templateData): void {
                extract($__templateData, EXTR_SKIP);
                require $__templateFile;
            })($this, $file, $data);
            $output = ob_get_clean();
        } catch (Throwable $exception) {
            while (ob_get_level() > $initialLevel) {
                ob_end_clean();
            }
            $this->currentBlock = null;
            throw $exception;
        }

        return $output === false ? '' : $output;
    }
}
