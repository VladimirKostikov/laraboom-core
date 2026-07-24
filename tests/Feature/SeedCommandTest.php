<?php

namespace LaraBoom\Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use LaraBoom\Tests\Fixtures\Category;
use LaraBoom\Tests\TestCase;

final class SeedCommandTest extends TestCase
{
    public function test_seed_inserts_rows_for_marked_resource(): void
    {
        $this->dropTable('categories');
        $this->syncResource(new Category);

        $exit = Artisan::call('seed', ['resource' => 'categories']);

        $this->assertSame(0, $exit);
        $this->assertDatabaseCount('categories', 2);
        $this->assertDatabaseHas('categories', ['name' => 'Tools']);
        $this->assertDatabaseHas('categories', ['name' => 'Gear']);
    }

    public function test_seed_fresh_clears_and_reseeds(): void
    {
        $this->dropTable('categories');
        $this->syncResource(new Category);
        (new Category)->query()->create(['name' => 'Old']);

        Artisan::call('seed', ['resource' => 'categories', '--fresh' => true]);

        $this->assertDatabaseCount('categories', 2);
        $this->assertDatabaseMissing('categories', ['name' => 'Old']);
    }
}
