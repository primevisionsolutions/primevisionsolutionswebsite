<?php

declare(strict_types=1);

namespace App\Tests\Unit\Content;

use App\Content\PreviewAccess;
use PHPUnit\Framework\TestCase;

final class PreviewAccessTest extends TestCase
{
    public function testSignedLinkOrConnectedAdministratorGrantsAccess(): void
    {
        $tokenOk = static fn(string $type, string $slug, string $token): bool => $token === hash('sha256', $type.$slug);

        $visitor = new PreviewAccess($tokenOk, static fn(): ?array => null);
        self::assertTrue($visitor->allows('article', 'brouillon', hash('sha256', 'articlebrouillon')));
        self::assertFalse($visitor->allows('article', 'brouillon', 'faux'));
        self::assertFalse($visitor->allows('page', 'brouillon', hash('sha256', 'articlebrouillon')), 'jeton lié au type');

        $admin = new PreviewAccess($tokenOk, static fn(): ?array => ['id' => 1]);
        self::assertTrue($admin->allows('page', 'brouillon', '1'));
        self::assertFalse($admin->allows('page', 'brouillon', ''), 'un administrateur doit demander l’aperçu explicitement');
    }
}
