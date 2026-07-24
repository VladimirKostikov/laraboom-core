<?php

namespace LaraBoom\Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use LaraBoom\Auth\GateRegistrar;
use LaraBoom\Registry\ResourceRegistry;
use LaraBoom\Runtime\CrudHandler;
use LaraBoom\Tests\Fixtures\Category;
use LaraBoom\Tests\Fixtures\LockedItem;
use LaraBoom\Tests\Fixtures\Widget;
use LaraBoom\Tests\TestCase;

final class ListQueryAndGatesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->dropTable('widgets');
        $this->dropTable('categories');
        $this->syncResource(new Category);
        $this->syncResource(new Widget);
        (new Category)->query()->create(['name' => 'Tools']);

        $crud = $this->app->make(CrudHandler::class);
        $widget = new Widget;

        $crud->store($widget, Request::create('/', 'POST', [
            'name' => 'Alpha',
            'email' => 'a@example.com',
            'password' => 'secret123',
            'price' => 500,
            'stock' => 2,
            'status' => 'draft',
            'featured' => false,
            'category_id' => 1,
        ]));

        $crud->store($widget, Request::create('/', 'POST', [
            'name' => 'Beta',
            'email' => 'b@example.com',
            'password' => 'secret123',
            'price' => 1500,
            'stock' => 9,
            'status' => 'active',
            'featured' => true,
            'category_id' => 1,
        ]));
    }

    public function test_filters_and_sort_query_params(): void
    {
        $page = $this->app->make(CrudHandler::class)->paginate(
            new Widget,
            Request::create('/api/widgets', 'GET', [
                'status' => 'active',
                'min_stock' => 5,
                'sort' => '-price',
            ]),
        );

        $this->assertCount(1, $page->items());
        $this->assertSame('Beta', $page->items()[0]['name']);
        $this->assertSame('15.00', $page->items()[0]['price_amount']);
        $this->assertArrayHasKey('category', $page->items()[0]);
    }

    public function test_gates_registered_from_allow(): void
    {
        $this->registerResource(new LockedItem);
        $this->app->make(GateRegistrar::class)->register($this->app->make(ResourceRegistry::class));

        $this->assertFalse(Gate::allows('locked_items.destroy'));
    }
}
