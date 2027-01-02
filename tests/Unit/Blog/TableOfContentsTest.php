<?php

declare(strict_types=1);

namespace App\Tests\Unit\Blog;

use App\Blog\Block\Heading2Block;
use App\Blog\Service\TableOfContents;
use PHPUnit\Framework\TestCase;

final class TableOfContentsTest extends TestCase
{
    public function testAnchorsComeFromHeadingTextAndStayUnique(): void
    {
        $toc = (new TableOfContents())->build([
            new Heading2Block('Agence web à Paris ou ailleurs : la localisation compte-t-elle ?'),
            new Heading2Block('Questions fréquentes'),
            new Heading2Block('Questions fréquentes'),
            new Heading2Block('?'),
        ]);

        self::assertSame([
            'agence-web-a-paris-ou-ailleurs-la-localisation-compte-t-elle',
            'questions-frequentes',
            'questions-frequentes-partie-3',
            'partie-4',
        ], array_column($toc['entries'], 'id'));
    }
}
