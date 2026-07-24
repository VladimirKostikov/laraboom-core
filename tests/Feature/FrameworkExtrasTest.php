<?php

namespace LaraBoom\Tests\Feature;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;
use LaraBoom\Attributes\Migrate;
use LaraBoom\Attributes\Scope;
use LaraBoom\Definition\Resource;
use LaraBoom\Tests\TestCase;
use function LaraBoom\Author\Text;
use function LaraBoom\Author\YesNo;

#[Migrate]
final class ScopedTag extends Resource
{
    public function fields(): array
    {
        return [
            Text('name', needed: true, unique: true),
            YesNo('active', starts_as: true),
        ];
    }

    #[Scope]
    public function onlyActive(Builder $query): void
    {
        $query->where('active', true);
    }
}

final class FrameworkExtrasTest extends TestCase
{
    public function test_unique_index_and_scope(): void
    {
        $this->dropTable('scoped_tags');
        $this->syncResource(new ScopedTag);

        $this->assertTrue(Schema::hasTable('scoped_tags'));

        $indexes = collect(Schema::getIndexes('scoped_tags'));
        $this->assertTrue($indexes->contains(
            fn (array $index): bool => ($index['unique'] ?? false) && ($index['columns'] ?? []) === ['name'],
        ));

        (new ScopedTag)->query()->create(['name' => 'live', 'active' => true]);
        (new ScopedTag)->newModel()->newQuery()->create(['name' => 'dead', 'active' => false]);

        $this->assertSame(1, (new ScopedTag)->query()->count());
        $this->assertSame(2, (new ScopedTag)->newModel()->newQuery()->count());
    }

    public function test_doctor_command_runs(): void
    {
        $this->artisan('doctor')->assertSuccessful();
    }
}
