<?php

namespace LaraBoom\Tests\Unit\Definition;

use LaraBoom\Tests\Fixtures\AccountUser;
use LaraBoom\Tests\Fixtures\Widget;
use LaraBoom\Tests\TestCase;
use function LaraBoom\Author\Text;

final class ResourceBaseTest extends TestCase
{
    public function test_name_fillable_casts_and_defaults(): void
    {
        $widget = new Widget;

        $this->assertSame('widgets', $widget->name());
        $this->assertSame('widgets', $widget->table());
        $this->assertContains('name', $widget->fillable());
        $this->assertSame('integer', $widget->casts()['stock']);
        $this->assertSame('hashed', $widget->casts()['password']);
        $this->assertSame(0, $widget->defaults()['stock']);
        $this->assertSame('draft', $widget->defaults()['status']);
        $this->assertTrue($widget->allows('store'));
        $this->assertFalse($widget->isAccount());
    }

    public function test_account_resource_is_flagged(): void
    {
        $this->assertTrue((new AccountUser)->isAccount());
    }

    public function test_store_and_update_validation_rules(): void
    {
        $widget = new Widget;
        $store = $widget->validationRules('store');
        $update = $widget->validationRules('update');

        $this->assertContains('required', $store['name']);
        $this->assertContains('sometimes', $update['name']);
        $this->assertNotContains('required', $update['name']);
    }

    public function test_readonly_fields_are_excluded_from_validation(): void
    {
        $resource = new class extends \LaraBoom\Definition\Resource
        {
            public function fields(): array
            {
                return [
                    Text('title', needed: true),
                    Text('slug')->readonly(),
                ];
            }
        };

        $this->assertSame(['title'], $resource->fillable());
        $this->assertArrayHasKey('title', $resource->validationRules('store'));
        $this->assertArrayNotHasKey('slug', $resource->validationRules('store'));
    }
}
