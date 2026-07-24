<?php

namespace LaraBoom\Attributes;

use Attribute;

/**
 * Cache mutating responses by Idempotency-Key header.
 *
 * `#[Idempotent]` → middleware idempotent:86400
 */
#[Attribute(Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
final class Idempotent
{
    public function __construct(
        public readonly int $ttlSeconds = 86400,
    ) {}

    public function middleware(): string
    {
        return 'idempotent:'.$this->ttlSeconds;
    }
}
