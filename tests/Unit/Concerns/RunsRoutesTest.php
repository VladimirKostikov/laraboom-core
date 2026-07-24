<?php

namespace LaraBoom\Tests\Unit\Concerns;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use LaraBoom\Attributes\Allow;
use LaraBoom\Attributes\Get;
use LaraBoom\Contracts\RouteHandler;
use LaraBoom\Definition\Resource;
use LaraBoom\Definition\Route;
use LaraBoom\Tests\TestCase;
use function LaraBoom\Author\Get as GetRoute;
use function LaraBoom\Author\Text;

final class RunsRoutesTest extends TestCase
{
    public function test_runs_route_handler_class(): void
    {
        $resource = new class extends Resource
        {
            public function fields(): array
            {
                return [Text('title')];
            }

            public function routes(): array
            {
                return [
                    GetRoute('ping', do: RoutePingHandler::class),
                ];
            }
        };

        $route = new Route(['GET'], '/ping', RoutePingHandler::class);
        $response = $resource->run($route, Request::create('/ping'));

        $this->assertSame('pong', $response);
    }

    public function test_allow_on_method_blocks_guests(): void
    {
        $resource = new class extends Resource
        {
            public function fields(): array
            {
                return [];
            }

            #[Get('secret')]
            #[Allow('auth')]
            public function secret(): string
            {
                return 'ok';
            }
        };

        $this->expectException(AuthorizationException::class);

        $resource->run(new Route(['GET'], '/secret', 'secret'), Request::create('/secret'));
    }
}

final class RoutePingHandler implements RouteHandler
{
    public function handle(Request $request, object $owner): mixed
    {
        return 'pong';
    }
}
