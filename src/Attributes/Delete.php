<?php

namespace LaraBoom\Attributes;

use Attribute;

#[Attribute(Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
final class Delete
{
    /**
     * @param  string|list<string>|null  $only
     */
    public function __construct(
        public readonly string $uri = '',
        public readonly string|array|null $only = null,
        public readonly ?string $name = null,
    ) {}
}
