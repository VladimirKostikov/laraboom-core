<?php

namespace LaraBoom\Tests\Fixtures;

use LaraBoom\Definition\Resource;
use function LaraBoom\Author\Text;

final class PlainItem extends Resource
{
    public function fields(): array
    {
        return [
            Text('title', needed: true),
        ];
    }
}
