<?php

namespace LaraBoom\Runtime;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use LaraBoom\Attributes\Job as JobAttribute;
use ReflectionClass;
use ReflectionMethod;

final class JobRunner implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * @param  class-string|string  $target  Class or Class@method
     * @param  list<mixed>  $args
     */
    public function __construct(
        public string $target,
        public array $args = [],
    ) {}

    public function handle(): void
    {
        if (str_contains($this->target, '@')) {
            [$class, $method] = explode('@', $this->target, 2);
            app($class)->{$method}(...$this->args);

            return;
        }

        $instance = new $this->target(...$this->args);

        if (is_callable($instance)) {
            $instance();

            return;
        }

        if (method_exists($instance, 'handle')) {
            $instance->handle();
        }
    }

    public static function target(string|array $job): string
    {
        if (is_array($job)) {
            return $job[0].'@'.$job[1];
        }

        return $job;
    }

    public static function marked(string $target): bool
    {
        return self::attribute($target) !== null;
    }

    public static function queued(string $target): bool
    {
        $attr = self::attribute($target);

        return $attr?->queue ?? true;
    }

    private static function attribute(string $target): ?JobAttribute
    {
        if (str_contains($target, '@')) {
            [$class, $method] = explode('@', $target, 2);

            if (! class_exists($class) || ! method_exists($class, $method)) {
                return null;
            }

            $attrs = (new ReflectionMethod($class, $method))->getAttributes(JobAttribute::class);

            return $attrs !== [] ? $attrs[0]->newInstance() : null;
        }

        if (! class_exists($target)) {
            return null;
        }

        $attrs = (new ReflectionClass($target))->getAttributes(JobAttribute::class);

        return $attrs !== [] ? $attrs[0]->newInstance() : null;
    }
}
