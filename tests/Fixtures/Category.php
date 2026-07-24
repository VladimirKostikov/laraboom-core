<?php

namespace LaraBoom\Tests\Fixtures;

use LaraBoom\Attributes\Migrate;
use LaraBoom\Definition\Examples;
use LaraBoom\Definition\Resource;
use function LaraBoom\Author\Examples;
use function LaraBoom\Author\Sample;
use function LaraBoom\Author\Text;

#[Migrate]
final class Category extends Resource
{
    public function fields(): array
    {
        return [
            Text('name', needed: true),
        ];
    }

    public function seeds(): Examples
    {
        return Examples(
            Sample('Tools'),
            Sample('Gear'),
        );
    }
}
