<?php

declare(strict_types=1);

namespace App\Estimate\Controller\Site;

use App\Content\Contract\ContentReaderInterface;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\View\ViewFactory;
use App\Estimate\Service\StylePageData;
use App\Localization\Contract\LocaleProviderInterface;

/**
 * Affiche la page publique du configurateur de style (/configurateur-style).
 */
final class StylePageController
{
    public function __construct(
        private readonly ViewFactory $views,
        private readonly ContentReaderInterface $content,
        private readonly LocaleProviderInterface $locales,
        private readonly StylePageData $pageData,
    ) {
    }

    public function show(Request $request): Response
    {
        $locale = $this->locales->current();

        return Response::html($this->views->create($request)->render('site/pages/style/index', array_merge($this->pageData->build($locale), [
            'currentPath' => '/configurateur-style',
            'title' => $this->content->text('configurateur.referencement.titre', $locale),
            'description' => $this->content->text('configurateur.referencement.description', $locale),
            'pageStyles' => [
                'styles/pages/service.css',
                'styles/pages/blog.css',
                'styles/pages/audit.css',
                'styles/pages/estimate.css',
                'styles/pages/style-preview.css',
                'styles/pages/style.css',
            ],
            'hasTurnstile' => true,
        ])));
    }
}
