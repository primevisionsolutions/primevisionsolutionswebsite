<?php

declare(strict_types=1);

namespace App\Blog\Block;

use App\Content\Contract\TokenValidatorInterface;
use InvalidArgumentException;

/**
 * Valide, encode et décode la suite ordonnée de blocs d'un article et ses zones d'édition.
 */
final class ArticleBlockCodec
{
    /** @var list<string> */
    private const array EDITOR_BLOCK_TYPES = ['callout', 'terms', 'table', 'faq'];

    public function __construct(
        private readonly RichTextSplitter $splitter,
        private readonly ArticleBlockFactory $factory,
        private readonly TokenValidatorInterface $tokens,
    ) {
    }

    /**
     * @return list<ArticleBlockInterface>
     */
    public function decodeEditorPayload(string $json): array
    {
        $decoded = $this->decodeJsonList($json);
        $blocks = [];

        foreach ($decoded as $entry) {
            if (!is_array($entry) || !is_string($entry['type'] ?? null)) {
                throw new InvalidArgumentException('Format de bloc invalide.');
            }
            $data = is_array($entry['data'] ?? null) ? $entry['data'] : [];
            if ($entry['type'] === 'richtext') {
                $html = is_string($data['html'] ?? null) ? $data['html'] : '';
                foreach ($this->splitter->split($html) as $textBlock) {
                    $blocks[] = $textBlock;
                }
                continue;
            }

            if (!in_array($entry['type'], self::EDITOR_BLOCK_TYPES, true)) {
                throw new InvalidArgumentException(sprintf('Type de bloc non autorisé : %s', $entry['type']));
            }

            $block = $this->factory->build($entry['type'], $data);
            if ($block !== null) {
                $blocks[] = $block;
            }
        }

        $this->assertTokensValid($blocks);

        return $blocks;
    }

    /**
     * @param list<ArticleBlockInterface> $blocks
     */
    public function encode(array $blocks): string
    {
        $payload = array_map(static fn (ArticleBlockInterface $b): array => $b->toArray(), $blocks);

        return (string) json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    /**
     * @return list<ArticleBlockInterface>
     */
    public function decodeStored(string $json): array
    {
        if (trim($json) === '') {
            return [];
        }
        $decoded = json_decode($json, true);
        if (!is_array($decoded)) {
            return [];
        }

        $blocks = [];
        foreach ($decoded as $entry) {
            if (!is_array($entry) || !is_string($entry['type'] ?? null)) {
                continue;
            }
            $data = is_array($entry['data'] ?? null) ? $entry['data'] : [];
            if (!in_array($entry['type'], self::EDITOR_BLOCK_TYPES, true)) {
                throw new InvalidArgumentException(sprintf('Type de bloc non autorisé : %s', $entry['type']));
            }

            $block = $this->factory->build($entry['type'], $data);
            if ($block !== null) {
                $blocks[] = $block;
            }
        }

        return $blocks;
    }

    /**
     * Regroupe les blocs texte consécutifs en zones richtext tout en conservant la position des blocs.
     *
     * @param list<ArticleBlockInterface> $blocks
     * @return list<array<string, mixed>>
     */
    public function toEditorZones(array $blocks): array
    {
        $zones = [];
        $textBuffer = [];

        foreach ($blocks as $block) {
            if ($this->isTextBlock($block)) {
                $textBuffer[] = $block;
                continue;
            }
            if ($textBuffer !== []) {
                $zones[] = ['type' => 'richtext', 'data' => ['html' => $this->splitter->join($textBuffer)]];
                $textBuffer = [];
            }
            $zones[] = $block->toArray();
        }

        if ($textBuffer !== [] || $zones === []) {
            $zones[] = ['type' => 'richtext', 'data' => ['html' => $this->splitter->join($textBuffer)]];
        }

        return $zones;
    }

    /**
     * @param list<ArticleBlockInterface> $blocks
     */
    private function assertTokensValid(array $blocks): void
    {
        foreach ($blocks as $block) {
            $this->tokens->assertKnownTokens($block->plainText());
        }
    }

    /**
     * @return list<mixed>
     */
    private function decodeJsonList(string $json): array
    {
        $decoded = json_decode($json, true);
        if (!is_array($decoded) || !array_is_list($decoded)) {
            throw new InvalidArgumentException('Contenu JSON invalide.');
        }

        return $decoded;
    }

    private function isTextBlock(ArticleBlockInterface $block): bool
    {
        return $block instanceof ParagraphBlock
            || $block instanceof Heading2Block
            || $block instanceof Heading3Block
            || $block instanceof ListBlock;
    }
}
