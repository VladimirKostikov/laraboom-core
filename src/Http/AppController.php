<?php

namespace LaraBoom\Http;

use Illuminate\Http\Request;
use LaraBoom\Registry\RouteRegistry;

final class AppController
{
    public function __construct(
        private readonly RouteRegistry $routes,
    ) {}

    public function __invoke(Request $request): mixed
    {
        $boomRoute = $request->route()?->defaults['boomRoute']
            ?? $request->route('boomRoute');

        if ($boomRoute === null) {
            abort(404);
        }

        [$path, $route] = $this->routes->get((int) $boomRoute);

        return $path->run($route, $request);
    }
}
