<?php

namespace LaraBoom\Attributes;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD)]
final class Notice
{
    /**
     * @param  list<string>  $via
     */
    public function __construct(
        public readonly array $via = ['database'],
    ) {}
}
