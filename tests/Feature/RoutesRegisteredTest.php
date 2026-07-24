<?php

namespace LaraBoom\Tests\Feature;

use Illuminate\Support\Facades\Route;
use LaraBoom\Tests\TestCase;

final class RoutesRegisteredTest extends TestCase
{
    public function test_crud_route_names_exist(): void
    {
        $this->assertTrue(Route::has('boom.index'));
        $this->assertTrue(Route::has('boom.store'));
        $this->assertTrue(Route::has('boom.show'));
        $this->assertTrue(Route::has('boom.update'));
        $this->assertTrue(Route::has('boom.destroy'));
        $this->assertFalse(Route::has('boom.action.record'));
        $this->assertFalse(Route::has('boom.create'));
    }
}
