<?php

namespace LaraBoom\Tests\Unit\Tinker;

use LaraBoom\Tests\Fixtures\Category;
use LaraBoom\Tests\Fixtures\Widget;
use LaraBoom\Tests\TestCase;
use LaraBoom\Tinker\BoomCaster;
use Symfony\Component\VarDumper\Caster\Caster;
use Symfony\Component\VarDumper\Cloner\Stub;

final class BoomCasterTest extends TestCase
{
    public function test_casts_resource_definition(): void
    {
        $resource = new Category;
        $cast = BoomCaster::castResource($resource, [], new Stub, false);

        $this->assertSame('categories', $cast[Caster::PREFIX_VIRTUAL.'name']);
        $this->assertSame('categories', $cast[Caster::PREFIX_VIRTUAL.'table']);
        $this->assertNotEmpty($cast[Caster::PREFIX_VIRTUAL.'fields']);
    }

    public function test_casts_resource_model_with_present(): void
    {
        $this->dropTable('categories');
        $this->syncResource(new Category);
        $model = (new Category)->query()->create(['name' => 'Tools']);

        $cast = BoomCaster::castResourceModel($model, [], new Stub, false);

        $this->assertSame('categories', $cast[Caster::PREFIX_VIRTUAL.'resource']);
        $this->assertSame('Tools', $cast[Caster::PREFIX_VIRTUAL.'present']['name']);
    }

    public function test_shell_execute_resolves_resources(): void
    {
        $this->dropTable('categories');
        $this->dropTable('widgets');
        $this->registerResource(new Category);
        $this->registerResource(new Widget);
        $this->app->make(\LaraBoom\Schema\SchemaSynchronizer::class)->sync();

        $this->artisan('shell', ['--execute' => 'echo res("categories")->name();'])
            ->expectsOutput('categories')
            ->assertSuccessful();
    }
}
