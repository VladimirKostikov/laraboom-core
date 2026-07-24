<?php

namespace LaraBoom\Attributes;

use Attribute;

/**
 * Eager-load relations on Resource::query().
 *
 * `#[With('category')]`, `#[With('category', 'lines')]`
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
final class With
{
    /** @var list<string> */
    public readonly array $relations;

    public function __construct(string ...$relations)
    {
        $this->relations = array_values($relations);
    }
}
