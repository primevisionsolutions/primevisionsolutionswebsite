<?php

declare(strict_types=1);

namespace App\Blog\Enum;

/**
 * Les neuf sujets d'article définis par la maquette du blog.
 */
enum ArticleTopic: string
{
    case Mobile = 'mobile';
    case App = 'app';
    case Ai = 'ai';
    case Shop = 'shop';
    case Ux = 'ux';
    case Data = 'data';
    case Maint = 'maint';
    case Seo = 'seo';
    case Web = 'web';

    public function labelKey(): string
    {
        return 'admin.articles.topic.' . $this->value;
    }
}
