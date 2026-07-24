<?php

namespace LaraBoom\Tests\Fixtures;

use LaraBoom\Attributes\Migrate;
use LaraBoom\Definition\Resource;
use function LaraBoom\Author\Text;

#[Migrate(timestamps: false)]
final class RenamedNote extends Resource
{
    public function name(): string
    {
        return 'notes';
    }

    public function table(): string
    {
        return 'notes';
    }

    public function fields(): array
    {
        return [
            Text('content', needed: true)->was('body'),
        ];
    }
}
