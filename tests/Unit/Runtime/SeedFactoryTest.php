<?php

namespace LaraBoom\Tests\Unit\Runtime;

use LaraBoom\Runtime\SeedFactory;
use LaraBoom\Tests\Fixtures\Category;
use LaraBoom\Tests\Fixtures\Widget;
use LaraBoom\Tests\TestCase;

final class SeedFactoryTest extends TestCase
{
    public function test_makes_rows_from_defaults(): void
    {
        $this->syncResource(new Category);
        (new Category)->query()->create(['name' => 'Tools']);

        $rows = SeedFactory::make(new Widget, 2);

        $this->assertCount(2, $rows);
        $this->assertSame('Name 1', $rows[0]['name']);
        $this->assertSame('Name 2', $rows[1]['name']);
        $this->assertSame('user1@example.com', $rows[0]['email']);
        $this->assertSame(0, $rows[0]['stock']);
        $this->assertSame('draft', $rows[0]['status']);
        $this->assertSame(1, $rows[0]['category_id']);
    }

    public function test_resolved_seeds_use_seeds_method(): void
    {
        $this->syncResource(new Category);

        $seeds = (new Category)->resolvedSeeds();

        $this->assertCount(2, $seeds);
        $this->assertSame('Tools', $seeds[0]['name']);
        $this->assertSame('Gear', $seeds[1]['name']);
    }

    public function test_widget_seeds_fill_missing_fields(): void
    {
        $this->syncResource(new Category);
        (new Category)->query()->create(['name' => 'Tools']);

        $seeds = (new Widget)->resolvedSeeds();

        $this->assertCount(2, $seeds);
        $this->assertSame('Alpha', $seeds[0]['name']);
        $this->assertSame('Beta', $seeds[1]['name']);
        $this->assertSame('user1@example.com', $seeds[0]['email']);
        $this->assertSame(1, $seeds[0]['category_id']);
    }
}
