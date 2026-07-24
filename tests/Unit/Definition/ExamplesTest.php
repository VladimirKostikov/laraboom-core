<?php

namespace LaraBoom\Tests\Unit\Definition;

use InvalidArgumentException;
use LaraBoom\Definition\Examples;
use LaraBoom\Tests\Fixtures\Category;
use LaraBoom\Tests\TestCase;
use function LaraBoom\Author\Examples as ExamplesHelper;
use function LaraBoom\Author\Sample;

final class ExamplesTest extends TestCase
{
    public function test_positional_rows_map_to_field_names(): void
    {
        $examples = ExamplesHelper(Sample('Tools'), Sample('Gear'));
        $resolved = $examples->resolve(new Category);

        $this->assertSame([
            ['name' => 'Tools'],
            ['name' => 'Gear'],
        ], $resolved);
    }

    public function test_assoc_rows_merge_defaults(): void
    {
        $examples = new Examples([
            ['name' => 'Custom'],
        ]);

        $this->assertSame([['name' => 'Custom']], $examples->resolve(new Category));
    }

    public function test_too_many_positional_values_throw(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new Examples([['a', 'b']]))->resolve(new Category);
    }
}
