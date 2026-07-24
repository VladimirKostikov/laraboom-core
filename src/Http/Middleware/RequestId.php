<?php

namespace LaraBoom\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

final class RequestId
{
    public function handle(Request $request, Closure $next): mixed
    {
        $id = $request->headers->get('X-Request-Id');

        if (! is_string($id) || $id === '') {
            $id = (string) Str::uuid();
        }

        $request->headers->set('X-Request-Id', $id);
        $request->attributes->set('request_id', $id);

        /** @var Response $response */
        $response = $next($request);
        $response->headers->set('X-Request-Id', $id);

        return $response;
    }
}
