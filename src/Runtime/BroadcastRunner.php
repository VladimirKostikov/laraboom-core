<?php

namespace LaraBoom\Runtime;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Queue\SerializesModels;
use LaraBoom\Attributes\Broadcast as BroadcastAttribute;
use ReflectionClass;
use ReflectionMethod;

class BroadcastRunner implements ShouldBroadcast
{
    use InteractsWithSockets;
    use SerializesModels;

    /**
     * @param  object|array{0: class-string, 1: string}  $broadcast
     * @param  list<mixed>  $args
     */
    public function __construct(
        public object|array $broadcast,
        public array $args = [],
    ) {}

    /**
     * @return list<Channel|PrivateChannel|PresenceChannel>
     */
    public function broadcastOn(): array
    {
        $attribute = $this->attribute();
        $names = array_values((array) ($attribute?->on ?? []));

        if ($names === []) {
            return [];
        }

        $channels = [];

        foreach ($names as $name) {
            $resolved = $this->interpolate((string) $name);

            $channels[] = match (true) {
                (bool) $attribute?->presence => new PresenceChannel($resolved),
                (bool) ($attribute?->private ?? true) => new PrivateChannel($resolved),
                default => new Channel($resolved),
            };
        }

        return $channels;
    }

    public function broadcastAs(): string
    {
        $attribute = $this->attribute();

        if ($attribute?->as !== null && $attribute->as !== '') {
            return $attribute->as;
        }

        if (is_array($this->broadcast)) {
            return $this->broadcast[1];
        }

        return class_basename($this->broadcast);
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        if (is_array($this->broadcast)) {
            [$class, $method] = $this->broadcast;
            $result = app($class)->{$method}(...$this->args);

            return is_array($result) ? $result : ['message' => (string) $result];
        }

        if (method_exists($this->broadcast, 'payload')) {
            $result = $this->broadcast->payload(...$this->args);

            return is_array($result) ? $result : ['message' => (string) $result];
        }

        if (method_exists($this->broadcast, 'broadcastWith')) {
            $result = $this->broadcast->broadcastWith(...$this->args);

            return is_array($result) ? $result : ['message' => (string) $result];
        }

        return [];
    }

    public static function immediate(object|array $broadcast): bool
    {
        return self::readAttribute($broadcast)?->now ?? false;
    }

    private function attribute(): ?BroadcastAttribute
    {
        return self::readAttribute($this->broadcast);
    }

    private static function readAttribute(object|array $broadcast): ?BroadcastAttribute
    {
        if (is_array($broadcast)) {
            [$class, $method] = $broadcast;

            if (! class_exists($class) || ! method_exists($class, $method)) {
                return null;
            }

            $attrs = (new ReflectionMethod($class, $method))->getAttributes(BroadcastAttribute::class);

            return $attrs !== [] ? $attrs[0]->newInstance() : null;
        }

        $attrs = (new ReflectionClass($broadcast))->getAttributes(BroadcastAttribute::class);

        return $attrs !== [] ? $attrs[0]->newInstance() : null;
    }

    private function interpolate(string $pattern): string
    {
        $model = null;

        foreach ($this->args as $arg) {
            if ($arg instanceof Model) {
                $model = $arg;
                break;
            }
        }

        return (string) preg_replace_callback(
            '/\{(\w+)\}/',
            static function (array $match) use ($model): string {
                $key = $match[1];

                if ($model !== null) {
                    $value = $model->getAttribute($key);

                    if ($value !== null) {
                        return (string) $value;
                    }
                }

                return $match[0];
            },
            $pattern,
        );
    }
}
