<?php

namespace LaraBoom\Attributes;

use Attribute;

/**
 * Apply a query constraint on Resource::query().
 *
 * public function onlyActive(Builder $query): void { $query->where('active', true); }
 */
#[Attribute(Attribute::TARGET_METHOD)]
final class Scope
{
    public function __construct(
        public readonly ?string $as = null,
    ) {}
}
