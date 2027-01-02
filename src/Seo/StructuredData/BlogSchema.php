<?php

declare(strict_types=1);

namespace App\Seo\StructuredData;

/**
 * Décrit le blog et ses articles en ligne.
 */
final readonly class BlogSchema implements SchemaInterface
{
    /**
     * @param list<BlogPostingSchema> $posts
     */
    public function __construct(
        private string $pageUrl,
        private string $name,
        private string $description,
        private array $posts,
    ) {
    }

    public function toArray(): array
    {
        return [
            '@type' => 'Blog',
            '@id' => $this->pageUrl . '#blog',
            'url' => $this->pageUrl,
            'name' => $this->name,
            'description' => $this->description,
            'blogPost' => array_map(static fn (BlogPostingSchema $post): array => $post->toArray(), $this->posts),
        ];
    }
}
