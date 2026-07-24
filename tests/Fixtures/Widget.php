<?php

namespace LaraBoom\Tests\Fixtures;

use Illuminate\Database\Eloquent\Builder;
use LaraBoom\Attributes\Filter;
use LaraBoom\Attributes\Get;
use LaraBoom\Attributes\Migrate;
use LaraBoom\Attributes\Post;
use LaraBoom\Attributes\With;
use LaraBoom\Definition\Examples;
use LaraBoom\Definition\Resource;
use function LaraBoom\Author\BelongsTo;
use function LaraBoom\Author\Email;
use function LaraBoom\Author\Examples;
use function LaraBoom\Author\Link;
use function LaraBoom\Author\Money;
use function LaraBoom\Author\Number;
use function LaraBoom\Author\OneOf;
use function LaraBoom\Author\Sample;
use function LaraBoom\Author\Secret;
use function LaraBoom\Author\Text;
use function LaraBoom\Author\YesNo;

#[Migrate]
#[With('category')]
final class Widget extends Resource
{
    public function fields(): array
    {
        return [
            Text('name', needed: true, max: 255)->sort()->filter(),
            Email('email', needed: true),
            Secret('password', needed: true),
            Money('price', needed: true, starts_as: 0)->sort()->filter(),
            Number('stock', needed: true, min: 0, starts_as: 0)->sort(),
            OneOf('status', ['draft', 'active', 'archived'], starts_as: 'draft')->filter()->sort(),
            YesNo('featured', starts_as: false),
            Link('category', to: Category::class, needed: true)->filter(),
        ];
    }

    public function relations(): array
    {
        return [
            BelongsTo('category', Category::class, 'category_id'),
        ];
    }

    #[Filter('min_stock')]
    public function minStock(Builder $query, mixed $value): void
    {
        $query->where('stock', '>=', (int) $value);
    }

    public function seeds(): Examples
    {
        return Examples(
            Sample('Alpha'),
            Sample('Beta'),
        );
    }

    #[Get('export')]
    public function export(): string
    {
        return 'csv';
    }

    #[Post('stock/adjust', only: 'api')]
    public function adjust(): string
    {
        return 'adjusted';
    }
}
