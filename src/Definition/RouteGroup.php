<?php

namespace LaraBoom\Definition;

final class RouteGroup
{
    /**
     * @param  list<Route|self>  $routes
     * @param  list<string>  $middleware
     */
    public function __construct(
        public readonly string $prefix,
        public readonly array $routes,
        public readonly array $middleware = [],
        public readonly ?string $name = null,
    ) {}
}
