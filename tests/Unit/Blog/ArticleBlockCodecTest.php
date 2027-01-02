<?php

declare(strict_types=1);

namespace App\Tests\Unit\Blog;

use App\Blog\Block\ArticleBlockCodec;
use App\Blog\Block\ArticleBlockFactory;
use App\Blog\Block\CalloutBlock;
use App\Blog\Block\FaqBlock;
use App\Blog\Block\Heading2Block;
use App\Blog\Block\Heading3Block;
use App\Blog\Block\ListBlock;
use App\Blog\Block\ParagraphBlock;
use App\Blog\Block\RichTextSplitter;
use App\Blog\Block\TableBlock;
use App\Blog\Block\TermsBlock;
use App\Content\Contract\TokenValidatorInterface;
use App\Core\Security\HtmlSanitizer;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

/**
 * Vérifie l'encodage, le décodage, la validation et le rejet des blocs d'article par ArticleBlockCodec.
 */
final class ArticleBlockCodecTest extends TestCase
{
    private function makeCodec(bool $tokensValid = true): ArticleBlockCodec
    {
        $validator = new class ($tokensValid) implements TokenValidatorInterface {
            public function __construct(private readonly bool $valid)
            {
            }

            public function assertKnownTokens(string $text): void
            {
                if (!$this->valid) {
                    throw new InvalidArgumentException('Repère inconnu : [prix:inconnu]');
                }
            }
        };

        return new ArticleBlockCodec(new RichTextSplitter(new HtmlSanitizer()), new ArticleBlockFactory(), $validator);
    }

    public function testRoundTripAllEightBlockTypesAndEditorZones(): void
    {
        $codec = $this->makeCodec();
        $payload = json_encode([
            ['type' => 'richtext', 'data' => ['html' => '<h2>Titre 2</h2><p>Paragraphe <b>gras</b></p><h3>Titre 3</h3><ul><li>Item A</li></ul>']],
            ['type' => 'callout', 'data' => ['title' => 'Astuce', 'text' => 'Contenu encadré']],
            ['type' => 'terms', 'data' => ['items' => [['term' => 'SEO', 'description' => 'Référencement']]]],
            ['type' => 'table', 'data' => ['headers' => ['Col 1', 'Col 2'], 'rows' => [['Val 1', 'Val 2']]]],
            ['type' => 'faq', 'data' => ['items' => [['question' => 'Pourquoi ?', 'answer' => 'Parce que.']]]],
        ], JSON_THROW_ON_ERROR);

        $blocks = $codec->decodeEditorPayload($payload);
        self::assertCount(8, $blocks);
        self::assertInstanceOf(Heading2Block::class, $blocks[0]);
        self::assertInstanceOf(ParagraphBlock::class, $blocks[1]);
        self::assertInstanceOf(Heading3Block::class, $blocks[2]);
        self::assertInstanceOf(ListBlock::class, $blocks[3]);
        self::assertInstanceOf(CalloutBlock::class, $blocks[4]);
        self::assertInstanceOf(TermsBlock::class, $blocks[5]);
        self::assertInstanceOf(TableBlock::class, $blocks[6]);
        self::assertInstanceOf(FaqBlock::class, $blocks[7]);

        $encoded = $codec->encode($blocks);
        $decoded = $codec->decodeStored($encoded);
        self::assertCount(8, $decoded);

        $zones = $codec->toEditorZones($decoded);
        self::assertSame('richtext', $zones[0]['type'] ?? null);
        self::assertSame('callout', $zones[1]['type'] ?? null);
        self::assertSame('faq', $zones[4]['type'] ?? null);
    }

    public function testRejectsInvalidPayloadUnknownBlockTypeAndUnknownToken(): void
    {
        $codec = $this->makeCodec();
        self::assertSame([], $codec->decodeStored(''));
        self::assertSame([], $codec->decodeStored('not-json'));

        try {
            $codec->decodeEditorPayload('[{"type":"script","data":{}}]');
            self::fail('Un type de bloc non autorisé doit lever une exception.');
        } catch (InvalidArgumentException $e) {
            self::assertStringContainsString('script', $e->getMessage());
        }

        try {
            $codec->decodeEditorPayload('[123]');
            self::fail('Un format de bloc invalide doit lever une exception.');
        } catch (InvalidArgumentException $e) {
            self::assertStringContainsString('Format', $e->getMessage());
        }

        $badTokenCodec = $this->makeCodec(false);
        $this->expectException(InvalidArgumentException::class);
        $badTokenCodec->decodeEditorPayload('[{"type":"callout","data":{"title":"Test","text":"[prix:inconnu]"}}]');
    }
}
