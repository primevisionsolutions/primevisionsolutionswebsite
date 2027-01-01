<?php

declare(strict_types=1);

namespace App\SiteAudit\Service;

use App\Seo\Contract\SitemapEntry;
use App\Seo\Contract\SitemapProviderInterface;

/**
 * Déclare la page Audit gratuit au plan du site. Aucune date : aucune n'est connue avec certitude.
 */
final class SiteAuditSitemapProvider implements SitemapProviderInterface
{
    public function entries(): iterable
    {
        yield new SitemapEntry('site_audit');
    }
}
