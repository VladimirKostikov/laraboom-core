<?php

namespace LaraBoom\Attributes;

use Attribute;
use InvalidArgumentException;

/**
 * Auto-seed this resource via `php boom seed` when `seeds()` is empty.
 *
 * Prefer `seeds()` with `Examples` / `Sample` for real demo rows.
 * Use this attribute only for generated filler: `#[Seed]` or `#[Seed(count: 5)]`.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final class Seed
{
    public function __construct(
        public readonly int $count = 2,
    ) {
        if ($this->count < 1) {
            throw new InvalidArgumentException('Seed count must be at least 1.');
        }
    }
}
