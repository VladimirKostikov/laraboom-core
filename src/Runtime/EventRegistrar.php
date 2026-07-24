<?php

namespace LaraBoom\Runtime;

use Illuminate\Contracts\Events\Dispatcher;
use LaraBoom\Support\AttributeScanner;

final class EventRegistrar
{
    public function __construct(
        private readonly Dispatcher $dispatcher,
    ) {}

    public function register(): void
    {
        foreach (AttributeScanner::listeners(app_path(), 'App') as [$event, $listener]) {
            $this->dispatcher->listen($event, $listener);
        }
    }
}
