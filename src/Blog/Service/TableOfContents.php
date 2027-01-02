<?php

declare(strict_types=1);

namespace App\Blog\Service;

use App\Blog\Block\ArticleBlockInterface;
use App\Blog\Block\Heading2Block;
use App\Shared\Text\Slugger;

/**
 * Construit le sommaire à partir des titres 2 du corps et leur attribue des ancres tirées de leur texte,
 * comme sur l’ancien site (Google les affiche comme liens directs).
 */
final class TableOfContents
{
    public function __construct(private readonly Slugger $slugger = new Slugger())
    {
    }

    /**
     * @param list<ArticleBlockInterface> $blocks
     * @return array{entries: list<array{id: string, title: string}>, bodyBlocks: list<array{type: string, block: ArticleBlockInterface, anchor: ?string}>}
     */
    public function build(array $blocks): array
    {
        $entries = [];
        $bodyBlocks = [];
        $counter = 0;
        $used = [];

        foreach ($blocks as $block) {
            $anchor = null;
            if ($block instanceof Heading2Block) {
                $counter++;
                // Repli « partie-N » pour un titre vide ou déjà utilisé.
                $anchor = $this->slugger->slugify($block->text);
                if ($anchor === '' || isset($used[$anchor])) {
                    $anchor = trim($anchor . '-partie-' . $counter, '-');
                }
                $used[$anchor] = true;
                $entries[] = ['id' => $anchor, 'title' => $block->text];
            }
            $bodyBlocks[] = [
                'type' => $block->type(),
                'block' => $block,
                'anchor' => $anchor,
            ];
        }

        return ['entries' => $entries, 'bodyBlocks' => $bodyBlocks];
    }
}
