<?php

namespace LaraBoom\Support;

use Closure;

final class Share
{
    /**
     * @var array<string, mixed>
     */
    private static array $values = [];

    public static function put(string $key, mixed $value): void
    {
        self::$values[$key] = $value;
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public static function many(array $values): void
    {
        foreach ($values as $key => $value) {
            self::put($key, $value);
        }
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        if (! array_key_exists($key, self::$values)) {
            return $default instanceof Closure ? $default() : $default;
        }

        $value = self::$values[$key];

        return $value instanceof Closure ? $value() : $value;
    }

    public static function has(string $key): bool
    {
        return array_key_exists($key, self::$values);
    }

    /**
     * @return array<string, mixed>
     */
    public static function all(): array
    {
        $resolved = [];

        foreach (self::$values as $key => $value) {
            $resolved[$key] = $value instanceof Closure ? $value() : $value;
        }

        return $resolved;
    }

    public static function flush(): void
    {
        self::$values = [];
    }
}
