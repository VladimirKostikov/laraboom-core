<?php

namespace LaraBoom\Runtime;

use Illuminate\Support\Facades\Broadcast;
use LaraBoom\Attributes\Channel as ChannelAttribute;
use LaraBoom\Support\AttributeScanner;

final class ChannelRegistrar
{
    public function register(): void
    {
        foreach (AttributeScanner::methods(app_path(), 'App', ChannelAttribute::class) as [$attribute, $target]) {
            /** @var ChannelAttribute $attribute */
            Broadcast::channel($attribute->name, function (mixed ...$args) use ($target): mixed {
                [$class, $method] = $target;

                return app($class)->{$method}(...$args);
            });
        }
    }
}
