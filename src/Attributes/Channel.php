<?php

namespace LaraBoom\Attributes;

use Attribute;

#[Attribute(Attribute::TARGET_METHOD)]
final class Channel
{
    public function __construct(
        public readonly string $name,
    ) {}
}
