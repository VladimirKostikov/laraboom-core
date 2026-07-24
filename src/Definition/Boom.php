<?php

namespace LaraBoom\Definition;

use Illuminate\Foundation\Configuration\Exceptions;
use LaraBoom\Http\Middleware\ThroughPipe;

abstract class Boom
{
    /**
     * @return array<string, string|class-string|\Closure>
     */
    public function through(): array
    {
        return [];
    }

    /**
     * @return array<string, mixed>
     */
    public function share(): array
    {
        return [];
    }

    public function exceptions(Exceptions $exceptions): void
    {
    }

    final public function apiPrefix(): string
    {
        return 'api';
    }

    public function apiUri(string $path = ''): string
    {
        $prefix = trim($this->apiPrefix(), '/');
        $path = trim($path, '/');

        if ($prefix === '') {
            return $path === '' ? '/' : '/'.$path;
        }

        return $path === '' ? '/'.$prefix : '/'.$prefix.'/'.$path;
    }

    /**
     * @return list<string>
     */
    public function apiPatterns(): array
    {
        $prefix = trim($this->apiPrefix(), '/');

        return $prefix === '' ? [] : [$prefix.'/*'];
    }

    /**
     * @param  string|list<string>|null  $only
     * @return list<string>
     */
    public function resolveMiddleware(string|array|null $only): array
    {
        if ($only === null || $only === []) {
            return [];
        }

        $aliases = $this->through();
        $resolved = [];

        foreach ((array) $only as $name) {
            $target = $aliases[$name] ?? $name;

            if ($target instanceof \Closure) {
                ThroughPipe::$map[$name] = $target;
                $resolved[] = ThroughPipe::class.':'.$name;

                continue;
            }

            $resolved[] = $target;
        }

        return $resolved;
    }
}
