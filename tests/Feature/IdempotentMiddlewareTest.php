<?php

namespace LaraBoom\Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use LaraBoom\Http\Middleware\Idempotent;
use LaraBoom\Tests\TestCase;

final class IdempotentMiddlewareTest extends TestCase
{
    public function test_replays_cached_response_for_same_key(): void
    {
        Cache::flush();
        $middleware = new Idempotent;
        $calls = 0;

        $run = function () use ($middleware, &$calls) {
            $request = Request::create('/pay/1/webhook', 'POST');
            $request->headers->set('Idempotency-Key', 'pay-1');

            return $middleware->handle($request, function () use (&$calls) {
                $calls++;

                return response()->json(['ok' => true, 'n' => $calls]);
            }, 60);
        };

        $first = $run();
        $second = $run();

        $this->assertSame(1, $calls);
        $this->assertSame($first->getContent(), $second->getContent());
    }
}
