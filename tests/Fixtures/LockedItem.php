<?php

namespace LaraBoom\Tests\Fixtures;

use LaraBoom\Attributes\Allow;
use LaraBoom\Attributes\Migrate;
use LaraBoom\Definition\Resource;
use function LaraBoom\Author\Text;

#[Migrate]
#[Allow('destroy', 'auth')]
final class LockedItem extends Resource
{
    public function fields(): array
    {
        return [
            Text('title', needed: true),
        ];
    }
}
