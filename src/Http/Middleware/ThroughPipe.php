<?php

namespace LaraBoom\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

final class ThroughPipe
{
    /**
     * @var array<string, Closure>
     */
    public static array $map = [];

    public function handle(Request $request, Closure $next, string $name): mixed
    {
        $pipe = self::$map[$name] ?? null;

        if ($pipe === null) {
            return $next($request);
        }

        return $pipe($request, $next);
    }
}
