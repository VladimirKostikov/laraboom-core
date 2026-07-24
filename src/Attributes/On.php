<?php

namespace LaraBoom\Attributes;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
final class On
{
    /**
     * @param  class-string|string  $event
     */
    public function __construct(
        public readonly string $event,
    ) {}
}
