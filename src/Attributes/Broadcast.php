<?php

namespace LaraBoom\Attributes;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD)]
final class Broadcast
{
    /**
     * @param  string|list<string>  $on
     */
    public function __construct(
        public readonly string|array $on,
        public readonly bool $private = true,
        public readonly bool $presence = false,
        public readonly bool $now = false,
        public readonly ?string $as = null,
    ) {}
}
