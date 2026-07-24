<?php

namespace LaraBoom\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

final class Idempotent
{
    public function handle(Request $request, Closure $next, int $ttl = 86400): mixed
    {
        if (! in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return $next($request);
        }

        $key = $request->header('Idempotency-Key');

        if (! is_string($key) || $key === '') {
            return $next($request);
        }

        $cacheKey = 'boom:idempotent:'.hash('xxh128', $request->method().'|'.$request->path().'|'.$key);

        if (Cache::has($cacheKey)) {
            $cached = Cache::get($cacheKey);

            return response(
                $cached['content'],
                $cached['status'],
                $cached['headers'] ?? [],
            );
        }

        /** @var Response $response */
        $response = $next($request);

        if ($response->getStatusCode() < 500) {
            Cache::put($cacheKey, [
                'content' => $response->getContent(),
                'status' => $response->getStatusCode(),
                'headers' => [
                    'Content-Type' => $response->headers->get('Content-Type', 'application/json'),
                    'Idempotency-Key' => $key,
                    'Idempotent-Replay' => 'false',
                ],
            ], $ttl);
        }

        $response->headers->set('Idempotency-Key', $key);

        return $response;
    }
}
