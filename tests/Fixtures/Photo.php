<?php

namespace LaraBoom\Tests\Fixtures;

use LaraBoom\Attributes\Migrate;
use LaraBoom\Definition\Resource;
use function LaraBoom\Author\Text;
use function LaraBoom\Author\Upload;

#[Migrate]
final class Photo extends Resource
{
    public function fields(): array
    {
        return [
            Text('title', needed: true, max: 255),
            Upload('image', needed: true),
        ];
    }
}
