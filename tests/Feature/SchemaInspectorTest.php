<?php

namespace LaraBoom\Tests\Feature;

use Illuminate\Support\Facades\Schema;
use LaraBoom\Schema\SchemaInspector;
use LaraBoom\Schema\SchemaSynchronizer;
use LaraBoom\Tests\Fixtures\Category;
use LaraBoom\Tests\Fixtures\Widget;
use LaraBoom\Tests\TestCase;

final class SchemaInspectorTest extends TestCase
{
    public function test_reports_missing_and_synced_tables(): void
    {
        $this->dropTable('categories');
        $this->dropTable('widgets');
        $this->registerResource(new Category);
        $this->registerResource(new Widget);

        $inspector = $this->app->make(SchemaInspector::class);
        $before = $inspector->for('categories');

        $this->assertSame('missing', $before['status']);
        $this->assertFalse($before['exists']);

        $this->app->make(SchemaSynchronizer::class)->sync();

        $after = $inspector->for('categories');
        $this->assertSame('synced', $after['status']);
        $this->assertTrue($after['exists']);
        $this->assertNotEmpty($after['columns']);
        $this->assertSame('ok', $after['columns'][0]['status']);
    }

    public function test_detects_extra_columns(): void
    {
        $this->dropTable('categories');
        $this->syncResource(new Category);

        Schema::table('categories', function ($table): void {
            $table->string('legacy_flag')->nullable();
        });

        $report = $this->app->make(SchemaInspector::class)->for('categories');

        $this->assertSame('extra', $report['status']);
        $extra = collect($report['columns'])->firstWhere('name', 'legacy_flag');
        $this->assertSame('extra', $extra['status']);
    }

    public function test_dry_sync_and_rebuild(): void
    {
        $this->dropTable('categories');
        $this->registerResource(new Category);
        $sync = $this->app->make(SchemaSynchronizer::class);

        $dry = $sync->sync('categories', dry: true);
        $this->assertFalse(Schema::hasTable('categories'));
        $this->assertStringContainsString('[dry] Would create table', $dry[0]);

        $sync->sync('categories');
        $this->assertTrue(Schema::hasTable('categories'));

        $rebuild = $sync->rebuild(dry: true);
        $this->assertTrue(Schema::hasTable('categories'));
        $this->assertTrue(collect($rebuild)->contains(fn ($m) => str_contains($m, '[dry] Would drop table')));

        $sync->rebuild();
        $this->assertTrue(Schema::hasTable('categories'));
    }

    public function test_prune_drops_extra_columns(): void
    {
        $this->dropTable('categories');
        $this->syncResource(new Category);

        Schema::table('categories', function ($table): void {
            $table->string('legacy_flag')->nullable();
        });

        $messages = $this->app->make(SchemaSynchronizer::class)->prune('categories');
        $this->assertTrue(collect($messages)->contains(fn ($m) => str_contains($m, 'legacy_flag')));
        $this->assertFalse(Schema::hasColumn('categories', 'legacy_flag'));
    }
}
