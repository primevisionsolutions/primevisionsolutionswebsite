<?php

declare(strict_types=1);

namespace App\Tests\Unit\Http;

use App\Http\Response;
use PHPUnit\Framework\TestCase;

final class ResponseTest extends TestCase
{
    public function testJsonResponse(): void
    {
        $response = Response::json(['ok' => true, 'message' => 'Déjà fait / ok'], 422);

        self::assertSame(422, $response->status());
        self::assertSame('{"ok":true,"message":"Déjà fait / ok"}', $response->body());
        self::assertSame('application/json; charset=utf-8', $response->headers()['Content-Type']);
    }

    public function testHeaderInjectionIsNeutralised(): void
    {
        $response = Response::redirect("/ok\r\nSet-Cookie: x=1");

        self::assertSame('/okSet-Cookie: x=1', $response->headers()['Location']);
    }
}
