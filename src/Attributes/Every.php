<?php

namespace LaraBoom\Attributes;

use Attribute;

#[Attribute(Attribute::TARGET_METHOD)]
final class Every
{
    public function __construct(
        public readonly string $freq = 'daily',
        public readonly ?string $at = null,
    ) {}
}
