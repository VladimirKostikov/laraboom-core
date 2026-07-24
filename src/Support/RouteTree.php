<?php

namespace LaraBoom\Support;

use LaraBoom\Definition\Route;
use LaraBoom\Definition\RouteGroup;

final class RouteTree
{
    /**
     * @param  list<Route|RouteGroup>  $items
     * @param  list<string>  $middleware
     * @return list<Route>
     */
    public static function flatten(
        array $items,
        string $uriPrefix = '',
        array $middleware = [],
        string $namePrefix = '',
    ): array {
        $routes = [];

        foreach ($items as $item) {
            if ($item instanceof RouteGroup) {
                $nextUri = trim($uriPrefix.'/'.trim($item->prefix, '/'), '/');
                $nextName = $namePrefix;

                if ($item->name !== null && $item->name !== '') {
                    $nextName .= $item->name.'.';
                } elseif ($item->prefix !== '') {
                    $nextName .= str_replace('/', '.', trim($item->prefix, '/')).'.';
                }

                $routes = array_merge($routes, self::flatten(
                    $item->routes,
                    $nextUri,
                    array_values(array_unique(array_merge($middleware, $item->middleware))),
                    $nextName,
                ));

                continue;
            }

            if (! $item instanceof Route) {
                continue;
            }

            $uri = trim($uriPrefix.'/'.trim($item->uri, '/'), '/');
            $name = $item->name;

            if ($name !== null && $namePrefix !== '') {
                $name = $namePrefix.$name;
            } elseif ($name === null && $namePrefix !== '' && is_string($item->handler)) {
                $name = rtrim($namePrefix, '.').'.'.$item->handler;
            } elseif ($name === null && is_string($item->handler)) {
                $name = $item->handler;
            }

            $routes[] = new Route(
                $item->methods,
                $uri === '' ? '/' : '/'.$uri,
                $item->handler,
                array_values(array_unique(array_merge($middleware, $item->middleware))),
                $name,
            );
        }

        return $routes;
    }
}
