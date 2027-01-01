<?php

declare(strict_types=1);

namespace App\SiteAudit\Controller\Site;

use App\Content\Contract\ContentReaderInterface;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\View\ViewFactory;
use App\Localization\Contract\LocaleResolverInterface;
use App\SiteAudit\Http\UrlNormalizer;
use App\SiteAudit\Service\AuditPageData;

/**
 * Affiche la page publique de l'audit gratuit (/audit-gratuit) avec exemple pré-rempli.
 */
final class AuditPageController
{
    public function __construct(
        private readonly ViewFactory $views,
        private readonly ContentReaderInterface $content,
        private readonly LocaleResolverInterface $locales,
        private readonly AuditPageData $pageData,
    ) {
    }

    public function show(Request $request): Response
    {
        $locale = $this->locales->current();
        $rawUrl = $request->query('url');
        $prefillUrl = is_string($rawUrl)
            ? mb_substr(trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', '', $rawUrl)), 0, UrlNormalizer::MAX_LENGTH, 'UTF-8')
            : '';

        $data = $this->pageData->build($locale, $prefillUrl);
        $title = $this->content->text('audit.seo.titre', $locale);
        $description = $this->content->text('audit.seo.description', $locale);

        $html = $this->views->create($request)->render('site/pages/audit/index', array_merge($data, [
            'currentPath' => '/audit-gratuit',
            'title' => $title,
            'description' => $description,
            'pageStyles' => ['styles/pages/service.css', 'styles/pages/audit.css'],
            'structuredData' => $data['structuredData'],
            'hasTurnstile' => true,
        ]));

        return Response::html($html);
    }
}
