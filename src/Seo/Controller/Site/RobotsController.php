<?php

declare(strict_types=1);

namespace App\Seo\Controller\Site;

use App\Core\Http\Response;
use App\Seo\Service\CanonicalUrl;

/**
 * Rend le fichier robots.txt : dashboard, envois et aperçus exclus, adresse du plan du site.
 */
final class RobotsController
{
    private const array DISALLOWED = [
        '/admin/',
        '/chatbot-lead',
        '/chatbot-ask',
        '/simulateur-lead',
        '/simulateur-pdf',
        '/audit-run',
        '/audit-lead',
        '/audit-pdf',
        '/atelier-lead',
        '/*?preview=',
    ];

    public function __construct(
        private readonly CanonicalUrl $canonicalUrl,
    ) {
    }

    public function show(): Response
    {
        $lines = ['User-agent: *', 'Allow: /'];
        foreach (self::DISALLOWED as $path) {
            $lines[] = 'Disallow: ' . $path;
        }

        return Response::text(implode("\n", [...$lines, '', 'Sitemap: ' . $this->canonicalUrl->absolute('/sitemap.xml'), '']));
    }
}
