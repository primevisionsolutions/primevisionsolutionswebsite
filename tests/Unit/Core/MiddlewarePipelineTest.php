<?php

declare(strict_types=1);

namespace App\Tests\Unit\Core;

use App\Core\Http\MiddlewareInterface;
use App\Core\Http\MiddlewarePipeline;
use App\Core\Http\Request;
use App\Core\Http\Response;
use Closure;
use PHPUnit\Framework\TestCase;

/**
 * Vérifie que les filtres HTTP s'exécutent dans l'ordre exact à l'entrée et inversé à la sortie.
 */
final class MiddlewarePipelineTest extends TestCase
{
    public function testMiddlewaresRunInExactOrder(): void
    {
        $log = [];
        $make = static function (string $name) use (&$log): MiddlewareInterface {
            return new class ($name, $log) implements MiddlewareInterface {
                /** @param list<string> $log */
                public function __construct(
                    private readonly string $name,
                    private array &$log,
                ) {
                }

                public function process(Request $request, Closure $next): Response
                {
                    $this->log[] = 'in:' . $this->name;
                    $response = $next($request);
                    $this->log[] = 'out:' . $this->name;

                    return $response;
                }
            };
        };

        $pipeline = new MiddlewarePipeline([$make('first'), $make('second')]);
        $request = new Request('GET', '/', [], [], [], [], []);
        $response = $pipeline->handle($request, static function () use (&$log): Response {
            $log[] = 'handler';

            return Response::text('ok');
        });

        self::assertSame(200, $response->statusCode());
        self::assertSame(['in:first', 'in:second', 'handler', 'out:second', 'out:first'], $log);
    }
}
