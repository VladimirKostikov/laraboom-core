<?php

namespace LaraBoom\Attributes;

use Attribute;

/**
 * Request-driven filter on Resource::query().
 *
 * `#[Filter]` → query key = method name
 * `#[Filter('min_price')]` → ?min_price=
 *
 * public function minPrice(Builder $query, mixed $value): void
 */
#[Attribute(Attribute::TARGET_METHOD)]
final class Filter
{
    public function __construct(
        public readonly ?string $as = null,
    ) {}
}
