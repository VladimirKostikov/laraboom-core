<?php

namespace LaraBoom\Attributes;

use Attribute;

/**
 * Sync this resource table via `php boom sync`.
 *
 * Click the attribute name to open options. Configure inline:
 * `#[Migrate]` or `#[Migrate(timestamps: false)]`
 */
#[Attribute(Attribute::TARGET_CLASS)]
final class Migrate
{
    public function __construct(
        public readonly bool $timestamps = true,
        public readonly bool $softDeletes = false,
    ) {}
}
