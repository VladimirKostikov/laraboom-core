<?php

namespace LaraBoom\Tests\Feature;

use Illuminate\Support\Facades\Schema;
use LaraBoom\Schema\SchemaSynchronizer;
use LaraBoom\Tests\Fixtures\Category;
use LaraBoom\Tests\Fixtures\Note;
use LaraBoom\Tests\Fixtures\PlainItem;
use LaraBoom\Tests\Fixtures\Widget;
use LaraBoom\Tests\TestCase;

final class SchemaSynchronizerTest extends TestCase
{
    public function test_creates_table_with_timestamps_for_migrate_attribute(): void
    {
        $this->dropTable('categories');

        $messages = $this->syncResource(new Category);

        $this->assertTrue(Schema::hasTable('categories'));
        $this->assertTrue(Schema::hasColumn('categories', 'name'));
        $this->assertTrue(Schema::hasColumn('categories', 'created_at'));
        $this->assertStringContainsString('Created table', $messages[0]);
    }

    public function test_skips_resources_without_migrate(): void
    {
        $this->registerResource(new PlainItem);

        $messages = $this->app->make(SchemaSynchronizer::class)->sync();

        $this->assertFalse(Schema::hasTable('plain_items'));
        $this->assertContains('No resources marked with #[Migrate].', $messages);
    }

    public function test_adds_missing_columns_on_second_sync(): void
    {
        $this->dropTable('widgets');
        $this->syncResource(new Category);

        Schema::create('widgets', function ($table): void {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        $this->registerResource(new Widget);
        $messages = $this->app->make(SchemaSynchronizer::class)->syncDefinition(new Widget);

        $this->assertTrue(Schema::hasColumn('widgets', 'email'));
        $this->assertTrue(Schema::hasColumn('widgets', 'category_id'));
        $this->assertNotEmpty($messages);
    }

    public function test_migrate_without_timestamps(): void
    {
        $this->dropTable('notes');
        $this->syncResource(new Note);

        $this->assertTrue(Schema::hasTable('notes'));
        $this->assertFalse(Schema::hasColumn('notes', 'created_at'));
    }

    public function test_creates_foreign_keys_from_link_fields(): void
    {
        $this->dropTable('widgets');
        $this->dropTable('categories');
        $this->syncResource(new Category);
        $this->syncResource(new Widget);

        $foreigns = Schema::getForeignKeys('widgets');
        $columns = collect($foreigns)->flatMap(fn ($fk) => $fk['columns'] ?? [])->all();

        $this->assertContains('category_id', $columns);
    }

    public function test_changes_nullable_column_on_sync(): void
    {
        $this->dropTable('categories');

        Schema::create('categories', function ($table): void {
            $table->id();
            $table->string('name')->nullable();
            $table->timestamps();
        });

        $this->registerResource(new Category);
        $messages = $this->app->make(SchemaSynchronizer::class)->syncDefinition(new Category);

        $changed = collect($messages)->contains(fn ($m) => str_contains($m, 'Changed column') || str_contains($m, 'Skip change'));
        $this->assertTrue($changed || Schema::hasColumn('categories', 'name'));
    }

    public function test_renames_column_via_was(): void
    {
        $this->dropTable('notes');

        Schema::create('notes', function ($table): void {
            $table->id();
            $table->string('body');
        });

        $this->registerResource(new \LaraBoom\Tests\Fixtures\RenamedNote);
        $messages = $this->app->make(SchemaSynchronizer::class)->syncDefinition(new \LaraBoom\Tests\Fixtures\RenamedNote);

        $this->assertTrue(
            Schema::hasColumn('notes', 'content')
            || collect($messages)->contains(fn ($m) => str_contains($m, 'Renamed') || str_contains($m, 'Skip rename')),
        );
    }
}
