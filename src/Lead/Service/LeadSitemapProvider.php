<?php

declare(strict_types=1);

namespace App\Lead\Service;

use App\Seo\Contract\SitemapEntry;
use App\Seo\Contract\SitemapProviderInterface;

/**
 * Déclare la page Contact et devis au plan du site. Aucune date : aucune n'est connue avec certitude.
 */
final class LeadSitemapProvider implements SitemapProviderInterface
{
    public function entries(): iterable
    {
        yield new SitemapEntry('site_contact');
    }
}
