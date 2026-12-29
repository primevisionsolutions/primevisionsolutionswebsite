<?php

declare(strict_types=1);

namespace App\Core\View;

use App\Core\Http\Request;
use App\Core\Routing\UrlGenerator;
use App\Core\Security\CsrfTokens;
use Closure;

/**
 * Construit une instance de View équipée des fonctions de vue déclarées par les modules.
 */
final class ViewFactory
{
    /** @var array<string, Closure> */
    private array $helpers = [];

    /**
     * @param list<ViewHelperInterface> $helperProviders
     */
    public function __construct(
        private readonly string $templatesDir,
        private readonly UrlGenerator $urls,
        private readonly CsrfTokens $csrfTokens,
        private readonly string $env,
        private readonly string $release,
        array $helperProviders = [],
    ) {
        foreach ($helperProviders as $provider) {
            foreach ($provider->functions() as $name => $callable) {
                $this->helpers[$name] = $callable;
            }
        }
    }

    public function create(Request $request): View
    {
        $nonce = (string) $request->attribute('csp_nonce', '');

        return new View(
            templatesDir: $this->templatesDir,
            urls: $this->urls,
            csrfTokens: $this->csrfTokens,
            env: $this->env,
            release: $this->release,
            nonce: $nonce,
            helpers: $this->helpers,
        );
    }
}
