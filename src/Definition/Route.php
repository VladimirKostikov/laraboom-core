<?php

namespace LaraBoom\Definition;

use Closure;

final class Route
{
    /**
     * @param  list<string>  $methods
     * @param  Closure|string|array{0: class-string, 1: string}|null  $handler
     * @param  list<string>  $middleware
     */
    public function __construct(
        public readonly array $methods,
        public readonly string $uri,
        public readonly Closure|string|array|null $handler = null,
        public readonly array $middleware = [],
        public readonly ?string $name = null,
    ) {}
}
