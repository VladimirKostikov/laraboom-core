<?php

namespace LaraBoom\Tests\Unit\Registry;

use InvalidArgumentException;
use LaraBoom\Registry\ResourceRegistry;
use LaraBoom\Tests\Fixtures\Category;
use LaraBoom\Tests\TestCase;

final class ResourceRegistryTest extends TestCase
{
    public function test_register_get_and_has(): void
    {
        $registry = new ResourceRegistry;
        $category = new Category;

        $registry->register($category);

        $this->assertTrue($registry->has('categories'));
        $this->assertSame($category, $registry->get('categories'));
        $this->assertArrayHasKey('categories', $registry->all());
    }

    public function test_unknown_resource_throws(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new ResourceRegistry)->get('missing');
    }
}
