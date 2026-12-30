<?php

declare(strict_types=1);

namespace App\Blog\Service;

use RuntimeException;

/**
 * Signal d'un conflit de version lorsqu'un autre compte a modifié l'article entre-temps.
 */
final class ArticleConflictException extends RuntimeException
{
}
