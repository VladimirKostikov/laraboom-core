<?php

namespace LaraBoom\Tests\Unit\Runtime;

use LaraBoom\Attributes\Fire;
use LaraBoom\Attributes\On;
use LaraBoom\Tests\TestCase;
use function LaraBoom\Author\fire;

final class EventRegistrarTest extends TestCase
{
    public function test_on_attribute_listener_is_invoked(): void
    {
        SampleListener::$called = false;
        SampleListener::$payload = null;

        $this->app['events']->listen(SampleFired::class, SampleListener::class);

        fire(new SampleFired('ok'));

        $this->assertTrue(SampleListener::$called);
        $this->assertSame('ok', SampleListener::$payload);
    }
}

#[Fire]
final class SampleFired
{
    public function __construct(public string $payload) {}
}

#[On(SampleFired::class)]
final class SampleListener
{
    public static bool $called = false;

    public static ?string $payload = null;

    public function __invoke(SampleFired $event): void
    {
        self::$called = true;
        self::$payload = $event->payload;
    }
}
