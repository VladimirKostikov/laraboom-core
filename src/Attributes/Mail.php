<?php

namespace LaraBoom\Attributes;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD)]
final class Mail
{
    public function __construct(
        public readonly string $title,
    ) {}
}
