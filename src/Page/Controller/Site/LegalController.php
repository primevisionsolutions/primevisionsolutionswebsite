<?php

declare(strict_types=1);

namespace App\Page\Controller\Site;

use App\Chatbot\Contract\ChatbotInterface;
use App\Content\Contract\ContentReaderInterface;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\View\ViewFactory;
use App\Page\Enum\MainPage;
use App\Seo\Contract\PageSchemasInterface;

/**
 * Affiche les mentions légales et la politique de confidentialité, deux pages de texte à sommaire.
 */
final class LegalController
{
    /** Ordre des parties ; chaque code sert aussi d'ancre (#cookies, #newsletter). */
    private const array LEGAL_SECTIONS = ['editeur', 'hebergeur', 'propriete', 'responsabilite', 'donnees', 'droit', 'contact'];

    private const array PRIVACY_SECTIONS = [
        'responsable', 'donnees', 'usages', 'newsletter', 'destinataires', 'durees',
        'cookies', 'robots', 'assistant', 'transferts', 'securite', 'droits', 'evolution',
    ];

    public function __construct(
        private readonly ContentReaderInterface $content,
        private readonly ViewFactory $views,
        private readonly PageSchemasInterface $pageSchemas,
        private readonly ChatbotInterface $chatbot,
    ) {
    }

    public function legal(Request $request): Response
    {
        return $this->renderPage($request, MainPage::Legal, self::LEGAL_SECTIONS);
    }

    public function privacy(Request $request): Response
    {
        // La partie sur l'assistant n'a de sens que lorsqu'il est proposé aux visiteurs.
        $sections = $this->chatbot->isEnabled()
            ? self::PRIVACY_SECTIONS
            : array_values(array_diff(self::PRIVACY_SECTIONS, ['assistant']));

        return $this->renderPage($request, MainPage::Privacy, $sections);
    }

    /** @param list<string> $sectionCodes */
    private function renderPage(Request $request, MainPage $page, array $sectionCodes): Response
    {
        $code = $page->contentPageCode();
        $heading = $this->content->text($code . '.ouverture.titre');
        $home = $this->content->text($code . '.ouverture.fil_accueil');

        return Response::html($this->views->create($request)->render('site/pages/text/legal', [
            'currentPath' => $page->path(),
            'title' => $this->content->text($code . '.referencement.titre'),
            'description' => $this->content->text($code . '.referencement.description'),
            'structuredData' => $this->pageSchemas->graph($this->pageSchemas->breadcrumbs($page->path(), [
                ['name' => $home, 'path' => '/'],
                ['name' => $heading, 'path' => $page->path()],
            ])),
            'homeLabel' => $home,
            'heading' => $heading,
            'updatedLabel' => $this->content->text($code . '.ouverture.mise_a_jour'),
            'summaryLabel' => $this->content->text($code . '.ouverture.sommaire'),
            'sections' => $this->loadSections($code, $sectionCodes),
        ]));
    }

    /**
     * Écarte les parties vidées depuis le dashboard : elles quittent aussi le sommaire.
     *
     * @param list<string> $sectionCodes
     * @return list<array{anchor: string, title: string, html: string}>
     */
    private function loadSections(string $pageCode, array $sectionCodes): array
    {
        $sections = [];
        foreach ($sectionCodes as $sectionCode) {
            $title = trim($this->content->text(sprintf('%s.%s.titre', $pageCode, $sectionCode)));
            $html = $this->content->html(sprintf('%s.%s.texte', $pageCode, $sectionCode));
            if ($title !== '' && $html !== '') {
                $sections[] = ['anchor' => $sectionCode, 'title' => $title, 'html' => $html];
            }
        }

        return $sections;
    }
}
