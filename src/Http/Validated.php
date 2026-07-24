<?php

namespace LaraBoom\Http;

use ArrayAccess;
use ArrayIterator;
use Countable;
use Illuminate\Support\Arr;
use IteratorAggregate;
use Traversable;

/**
 * Validated request payload from #[Check].
 *
 * @implements ArrayAccess<string, mixed>
 * @implements IteratorAggregate<string, mixed>
 */
final class Validated implements ArrayAccess, Countable, IteratorAggregate
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        private readonly array $data,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        return new self($data);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return Arr::get($this->data, $key, $default);
    }

    public function string(string $key, ?string $default = null): ?string
    {
        $value = $this->get($key, $default);

        return $value === null ? null : (string) $value;
    }

    public function int(string $key, ?int $default = null): ?int
    {
        $value = $this->get($key, $default);

        return $value === null ? null : (int) $value;
    }

    public function bool(string $key, ?bool $default = null): ?bool
    {
        $value = $this->get($key, $default);

        return $value === null ? null : (bool) $value;
    }

    public function has(string $key): bool
    {
        return Arr::has($this->data, $key);
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return $this->data;
    }

    /**
     * @param  list<string>|null  $keys
     * @return array<string, mixed>
     */
    public function only(?array $keys = null): array
    {
        return $keys === null ? $this->data : Arr::only($this->data, $keys);
    }

    public function offsetExists(mixed $offset): bool
    {
        return isset($this->data[$offset]);
    }

    public function offsetGet(mixed $offset): mixed
    {
        return $this->data[$offset] ?? null;
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        throw new \LogicException('Validated payload is read-only.');
    }

    public function offsetUnset(mixed $offset): void
    {
        throw new \LogicException('Validated payload is read-only.');
    }

    public function count(): int
    {
        return count($this->data);
    }

    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->data);
    }

    public function __get(string $name): mixed
    {
        return $this->get($name);
    }

    public function __isset(string $name): bool
    {
        return $this->has($name);
    }
}
