<?php

namespace LaraBoom\Runtime;

use Illuminate\Support\Facades\Route as Router;
use Illuminate\Support\Facades\View;
use LaraBoom\Definition\Boom;
use LaraBoom\Definition\Path;
use LaraBoom\Definition\Route;
use LaraBoom\Http\AppController;
use LaraBoom\Registry\RouteRegistry;
use LaraBoom\Support\Share;

final class AppRegistrar
{
    public function register(Boom $app, RouteRegistry $routes): void
    {
        Share::many($app->share());

        View::composer('*', static function ($view): void {
            $view->with(Share::all());
        });

        foreach ($routes->all() as $index => [$owner, $route]) {
            if (! $owner instanceof Path || ! $route instanceof Route) {
                continue;
            }

            $uri = $route->uri === '/' ? '/' : $route->uri;
            $stack = str_starts_with(ltrim($uri, '/'), 'api') ? 'api' : 'web';
            $middleware = $app->resolveMiddleware(
                $route->middleware === [] ? null : $route->middleware,
            );

            $action = Router::middleware($stack)
                ->match($route->methods, $uri, AppController::class)
                ->defaults('boomRoute', $index);

            if ($middleware !== []) {
                $action->middleware($middleware);
            }

            if ($route->name !== null) {
                $action->name($route->name);
            }
        }
    }
}
