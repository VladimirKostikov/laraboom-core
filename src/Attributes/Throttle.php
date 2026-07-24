<?php

namespace LaraBoom\Attributes;

use Attribute;

/**
 * Rate-limit a Path/Resource route method.
 *
 * `#[Throttle(60, 1)]` → middleware throttle:60,1
 */
#[Attribute(Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
final class Throttle
{
    public function __construct(
        public readonly int $maxAttempts = 60,
        public readonly int $decayMinutes = 1,
        public readonly ?string $prefix = null,
    ) {}

    public function middleware(): string
    {
        $base = "throttle:{$this->maxAttempts},{$this->decayMinutes}";

        return $this->prefix !== null ? "{$base},{$this->prefix}" : $base;
    }
}
