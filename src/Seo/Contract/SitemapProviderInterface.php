<?php

declare(strict_types=1);

namespace App\Seo\Contract;

/**
 * Contrat des fournisseurs d'entrées pour le plan du site XML.
 */
interface SitemapProviderInterface
{
    /**
     * @return iterable<SitemapEntry>
     */
    public function entries(): iterable;
}
