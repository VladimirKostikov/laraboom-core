<?php

namespace LaraBoom\Registry;

use LaraBoom\Definition\Route;
use LaraBoom\Support\RouteTree;

final class RouteRegistry
{
    /**
     * @var list<array{0: object, 1: Route}>
     */
    private array $entries = [];

    /**
     * @param  list<\LaraBoom\Definition\Route|\LaraBoom\Definition\RouteGroup>  $routes
     */
    public function add(object $owner, array $routes = []): void
    {
        if ($routes === [] && method_exists($owner, 'routes')) {
            $routes = $owner->routes();
        }

        foreach (RouteTree::flatten($routes) as $route) {
            $this->entries[] = [$owner, $route];
        }
    }

    public function push(object $owner, Route $route): int
    {
        $this->entries[] = [$owner, $route];

        return array_key_last($this->entries);
    }

    /**
     * @return array{0: object, 1: Route}
     */
    public function get(int $index): array
    {
        if (! isset($this->entries[$index])) {
            abort(404);
        }

        return $this->entries[$index];
    }

    /**
     * @return list<array{0: object, 1: Route}>
     */
    public function all(): array
    {
        return $this->entries;
    }
}
