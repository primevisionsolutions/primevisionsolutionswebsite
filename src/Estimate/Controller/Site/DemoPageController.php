<?php

declare(strict_types=1);

namespace App\Estimate\Controller\Site;

use App\Content\Contract\ContentReaderInterface;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\View\ViewFactory;
use App\Estimate\Service\DemoTrades;
use App\Localization\Contract\LocaleProviderInterface;
use App\Seo\Contract\PageSchemasInterface;

/**
 * Affiche la démonstration d'assistant (/demo-ia), jouée dans le navigateur sans service extérieur.
 */
final class DemoPageController
{
    private const string PATH = '/demo-ia';

    public function __construct(
        private readonly ViewFactory $views,
        private readonly ContentReaderInterface $content,
        private readonly LocaleProviderInterface $locales,
        private readonly DemoTrades $trades,
        private readonly PageSchemasInterface $pageSchemas,
    ) {
    }

    public function show(Request $request): Response
    {
        $locale = $this->locales->current();
        $text = fn (string $key): string => $this->content->text(DemoTrades::PAGE . '.' . $key, $locale);
        $faq = $this->content->items(DemoTrades::PAGE . '.faq.questions', $locale);

        return Response::html($this->views->create($request)->render('site/pages/demo/index', [
            'currentPath' => self::PATH,
            'title' => $text('referencement.titre'),
            'description' => $text('referencement.description'),
            'trades' => $this->trades->all($locale),
            'formChoices' => $this->trades->formChoices($locale),
            'faq' => $faq,
            'networkError' => $this->content->text('formulaires.erreurs.echec_envoi', $locale),
            'structuredData' => $this->pageSchemas->graph(
                $this->pageSchemas->breadcrumbs(self::PATH, [
                    ['name' => $text('ouverture.fil_accueil'), 'path' => '/'],
                    ['name' => $text('ouverture.fil_courant'), 'path' => self::PATH],
                ]),
                $this->pageSchemas->webApplication(self::PATH, $text('ouverture.fil_courant'), $text('referencement.description'), 'BusinessApplication', true),
                $this->pageSchemas->faq(self::PATH, $faq),
            ),
        ]));
    }
}
