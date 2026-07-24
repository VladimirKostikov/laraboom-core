<?php

namespace LaraBoom\Tests\Fixtures;

use LaraBoom\Attributes\Migrate;
use LaraBoom\Definition\Resource;
use function LaraBoom\Author\Text;

#[Migrate(timestamps: false)]
final class Note extends Resource
{
    public function fields(): array
    {
        return [
            Text('body', needed: true),
        ];
    }
}
