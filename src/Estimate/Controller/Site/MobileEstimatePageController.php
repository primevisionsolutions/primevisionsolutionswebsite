<?php

declare(strict_types=1);

namespace App\Estimate\Controller\Site;

use App\Content\Contract\ContentReaderInterface;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\View\ViewFactory;
use App\Estimate\Service\MobileEstimatePageData;
use App\Localization\Contract\LocaleProviderInterface;

/**
 * Affiche la page publique du simulateur d'application mobile (/simulateur-mobile).
 */
final class MobileEstimatePageController
{
    public function __construct(
        private readonly ViewFactory $views,
        private readonly ContentReaderInterface $content,
        private readonly LocaleProviderInterface $locales,
        private readonly MobileEstimatePageData $pageData,
    ) {
    }

    public function show(Request $request): Response
    {
        $locale = $this->locales->current();

        return Response::html($this->views->create($request)->render('site/pages/mobile-estimate/index', array_merge($this->pageData->build($locale), [
            'currentPath' => '/simulateur-mobile',
            'title' => $this->content->text('simulateur-mobile.referencement.titre', $locale),
            'description' => $this->content->text('simulateur-mobile.referencement.description', $locale),
            'pageStyles' => [
                'styles/pages/service.css',
                'styles/pages/blog.css',
                'styles/pages/audit.css',
                'styles/pages/estimate.css',
                'styles/pages/mobile-estimate.css',
            ],
            'hasTurnstile' => true,
        ])));
    }
}
