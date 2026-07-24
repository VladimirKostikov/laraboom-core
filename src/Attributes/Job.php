<?php

namespace LaraBoom\Attributes;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD)]
final class Job
{
    public function __construct(
        public readonly bool $queue = true,
    ) {}
}
