<?php

namespace LaraBoom\Attributes;

use Attribute;

#[Attribute(Attribute::TARGET_METHOD)]
final class Check
{
    /**
     * @param  array<string, mixed>  $rules
     */
    public function __construct(
        public readonly array $rules,
    ) {}
}
