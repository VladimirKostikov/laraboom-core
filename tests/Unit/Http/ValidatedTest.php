<?php

namespace LaraBoom\Tests\Unit\Http;

use LaraBoom\Http\Validated;
use LaraBoom\Tests\TestCase;

final class ValidatedTest extends TestCase
{
    public function test_accessors(): void
    {
        $data = Validated::from([
            'customer' => 'Ada',
            'qty' => '2',
            'ok' => true,
        ]);

        $this->assertSame('Ada', $data->string('customer'));
        $this->assertSame(2, $data->int('qty'));
        $this->assertTrue($data->bool('ok'));
        $this->assertSame('Ada', $data['customer']);
        $this->assertSame('Ada', $data->customer);
        $this->assertCount(3, $data);
    }
}
