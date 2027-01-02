<?php

declare(strict_types=1);

namespace App\Estimate\Controller\Site;

use App\Content\Contract\ContentReaderInterface;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\View\ViewFactory;
use App\Estimate\Service\EstimatePageData;
use App\Localization\Contract\LocaleProviderInterface;

/**
 * Affiche la page publique du simulateur de budget (/simulateur).
 */
final class EstimatePageController
{
    public function __construct(
        private readonly ViewFactory $views,
        private readonly ContentReaderInterface $content,
        private readonly LocaleProviderInterface $locales,
        private readonly EstimatePageData $pageData,
    ) {
    }

    public function show(Request $request): Response
    {
        $locale = $this->locales->current();
        $rawService = $request->query('service');
        $requested = is_string($rawService) ? trim($rawService) : null;

        $data = $this->pageData->build($locale, $requested);
        $title = $this->content->text('simulateur.referencement.titre', $locale);
        $description = $this->content->text('simulateur.referencement.description', $locale);

        $html = $this->views->create($request)->render('site/pages/estimate/index', array_merge($data, [
            'currentPath' => '/simulateur',
            'title' => $title,
            'description' => $description,
            'pageStyles' => [
                'styles/pages/service.css',
                'styles/pages/blog.css',
                'styles/pages/audit.css',
                'styles/pages/estimate.css',
            ],
            'structuredData' => $data['structuredData'],
            'hasTurnstile' => true,
        ]));

        return Response::html($html);
    }
}
