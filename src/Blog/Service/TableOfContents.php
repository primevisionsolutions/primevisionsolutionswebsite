<?php

declare(strict_types=1);

namespace App\Blog\Service;

use App\Blog\Block\ArticleBlockInterface;
use App\Blog\Block\Heading2Block;

/**
 * Construit le sommaire à partir des titres 2 du corps et leur attribue des ancres stables partie-N.
 */
final class TableOfContents
{
    /**
     * @param list<ArticleBlockInterface> $blocks
     * @return array{entries: list<array{id: string, title: string}>, bodyBlocks: list<array{type: string, block: ArticleBlockInterface, anchor: ?string}>}
     */
    public function build(array $blocks): array
    {
        $entries = [];
        $bodyBlocks = [];
        $counter = 0;

        foreach ($blocks as $block) {
            $anchor = null;
            if ($block instanceof Heading2Block) {
                $counter++;
                $anchor = 'partie-' . $counter;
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
