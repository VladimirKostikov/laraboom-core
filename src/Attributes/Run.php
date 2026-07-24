<?php

namespace LaraBoom\Attributes;

use Attribute;

#[Attribute(Attribute::TARGET_METHOD)]
final class Run
{
    public function __construct(
        public readonly string $signature,
        public readonly string $about = '',
    ) {}
}
