<?php

namespace LaraBoom\Tests\Fixtures;

use LaraBoom\Attributes\Account;
use LaraBoom\Attributes\Migrate;
use LaraBoom\Definition\Resource;
use function LaraBoom\Author\Email;
use function LaraBoom\Author\Secret;
use function LaraBoom\Author\Text;

#[Account]
#[Migrate]
final class AccountUser extends Resource
{
    public function fields(): array
    {
        return [
            Text('name', needed: true),
            Email('email'),
            Secret('password'),
        ];
    }
}
