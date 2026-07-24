<?php

namespace LaraBoom\Tests\Unit\Attributes;

use InvalidArgumentException;
use LaraBoom\Attributes\Migrate;
use LaraBoom\Attributes\Seed;
use LaraBoom\Tests\TestCase;

final class AttributesTest extends TestCase
{
    public function test_seed_rejects_zero_count(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Seed(0);
    }

    public function test_migrate_defaults_timestamps_on(): void
    {
        $this->assertTrue((new Migrate)->timestamps);
        $this->assertFalse((new Migrate(timestamps: false))->timestamps);
    }
}
