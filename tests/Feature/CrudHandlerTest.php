<?php

namespace LaraBoom\Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use LaraBoom\Runtime\CrudHandler;
use LaraBoom\Tests\Fixtures\Category;
use LaraBoom\Tests\Fixtures\Photo;
use LaraBoom\Tests\Fixtures\Widget;
use LaraBoom\Tests\TestCase;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class CrudHandlerTest extends TestCase
{
    private CrudHandler $crud;

    private Widget $widget;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dropTable('widgets');
        $this->dropTable('categories');
        $this->syncResource(new Category);
        $this->syncResource(new Widget);
        (new Category)->query()->create(['name' => 'Tools']);

        $this->crud = $this->app->make(CrudHandler::class);
        $this->widget = new Widget;
    }

    public function test_store_creates_record(): void
    {
        $row = $this->crud->store($this->widget, Request::create('/api/widgets', 'POST', [
            'name' => 'Alpha',
            'email' => 'a@example.com',
            'password' => 'secret123',
            'price' => 100,
            'stock' => 5,
            'status' => 'draft',
            'featured' => false,
            'category_id' => 1,
        ]));

        $this->assertSame('Alpha', $row['name']);
        $this->assertSame(5, $row['stock']);
        $this->assertArrayNotHasKey('password', $row);
        $this->assertDatabaseHas('widgets', ['name' => 'Alpha']);
    }

    public function test_store_validation_fails(): void
    {
        $this->expectException(ValidationException::class);

        $this->crud->store($this->widget, Request::create('/api/widgets', 'POST', [
            'name' => 'Alpha',
        ]));
    }

    public function test_update_ignores_blank_secret(): void
    {
        $created = $this->crud->store($this->widget, Request::create('/', 'POST', [
            'name' => 'Alpha',
            'email' => 'a@example.com',
            'password' => 'secret123',
            'price' => 100,
            'stock' => 1,
            'status' => 'draft',
            'featured' => false,
            'category_id' => 1,
        ]));

        $hash = DB::table('widgets')->where('id', $created['id'])->value('password');

        $updated = $this->crud->update($this->widget, Request::create('/', 'PUT', [
            'name' => 'Beta',
            'password' => '',
        ]), $created['id']);

        $this->assertSame('Beta', $updated['name']);
        $this->assertSame($hash, DB::table('widgets')->where('id', $created['id'])->value('password'));
    }

    public function test_destroy_removes_record(): void
    {
        $created = $this->crud->store($this->widget, Request::create('/', 'POST', [
            'name' => 'Alpha',
            'email' => 'a@example.com',
            'password' => 'secret123',
            'price' => 100,
            'stock' => 1,
            'status' => 'draft',
            'featured' => false,
            'category_id' => 1,
        ]));

        $this->crud->destroy($this->widget, $created['id']);

        $this->assertDatabaseMissing('widgets', ['id' => $created['id']]);
    }

    public function test_missing_record_throws_not_found(): void
    {
        $this->expectException(NotFoundHttpException::class);

        $this->crud->findOrFail($this->widget, 999);
    }

    public function test_store_uploads_file_and_presents_url(): void
    {
        Storage::fake('public');
        $this->dropTable('photos');
        $this->syncResource(new Photo);

        $file = UploadedFile::fake()->image('shot.jpg');
        $request = Request::create('/api/photos', 'POST', ['title' => 'Cover'], files: [
            'image' => $file,
        ]);

        $row = $this->crud->store(new Photo, $request);

        $this->assertSame('Cover', $row['title']);
        $this->assertNotEmpty($row['image']);
        $this->assertArrayHasKey('image_url', $row);
        Storage::disk('public')->assertExists($row['image']);
    }
}
