<?php

namespace LaraBoom\Tests\Unit\Author;

use LaraBoom\Tests\Fixtures\Category;
use LaraBoom\Tests\TestCase;
use function LaraBoom\Author\Email;
use function LaraBoom\Author\Link;
use function LaraBoom\Author\Number;
use function LaraBoom\Author\OneOf;
use function LaraBoom\Author\OnDay;
use function LaraBoom\Author\Secret;
use function LaraBoom\Author\Story;
use function LaraBoom\Author\Text;
use function LaraBoom\Author\Upload;
use function LaraBoom\Author\Money;
use function LaraBoom\Author\YesNo;

final class FieldHelpersTest extends TestCase
{
    public function test_text_and_story_rules(): void
    {
        $text = Text('name', needed: true, max: 255);
        $story = Story('body', needed: false);

        $this->assertSame('string', $text->type);
        $this->assertSame(['required', 'max:255'], $text->rules);
        $this->assertSame('text', $story->type);
        $this->assertSame(['nullable'], $story->rules);
    }

    public function test_email_secret_number_enum_bool_date(): void
    {
        $this->assertSame(['required', 'email', 'max:255'], Email('email')->rules);
        $this->assertSame(['required', 'string', 'min:8'], Secret()->rules);
        $this->assertSame('secret', Secret()->type);
        $this->assertSame(['required', 'integer', 'min:0'], Number('price', needed: true, min: 0)->rules);
        $this->assertSame(0, Number('stock', starts_as: 0)->default);
        $this->assertSame(['required', 'in:draft,active'], OneOf('status', ['draft', 'active'])->rules);
        $this->assertFalse(YesNo('featured')->default);
        $this->assertSame(['required', 'date'], OnDay('starts_on')->rules);
        $this->assertSame(['nullable', 'date'], OnDay('ends_on', needed: false)->rules);
    }

    public function test_link_adds_id_suffix_and_exists_rule(): void
    {
        $field = Link('category', to: Category::class, needed: true, show: 'name');

        $this->assertSame('category_id', $field->name);
        $this->assertSame('link', $field->type);
        $this->assertSame('name', $field->display);
        $this->assertContains('required', $field->rules);
        $this->assertContains('exists:categories,id', $field->rules);
        $this->assertSame('integer', $field->columnType());
        $this->assertSame('categories', $field->foreignTable());
    }

    public function test_upload_is_file_field(): void
    {
        $field = Upload('image', needed: true);

        $this->assertSame('file', $field->type);
        $this->assertSame('string', $field->columnType());
        $this->assertSame(['required', 'file'], $field->rules);
        $this->assertTrue($field->isRequired());
    }

    public function test_money_is_cents_integer(): void
    {
        $field = Money('price', currency: 'USD');

        $this->assertSame('money', $field->type);
        $this->assertSame('integer', $field->columnType());
        $this->assertSame('USD', $field->currency);
        $this->assertTrue($field->isRequired());
    }
}
