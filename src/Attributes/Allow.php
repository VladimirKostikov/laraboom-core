<?php

namespace LaraBoom\Attributes;

use Attribute;

/**
 * Gate a CRUD ability on this resource, or a Path method.
 *
 * Resource (class): `#[Allow('update', 'auth')]`, `#[Allow('destroy', false)]`
 * Path (method):    `#[Allow(rule: 'auth')]`, `#[Allow(rule: 'owner')]`
 *
 * Built-in rules: true, false, auth, guest, owner (user_id).
 * Or a method name on the owner: `#[Allow('update', 'canEdit')]`
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
final class Allow
{
    public function __construct(
        public readonly string $action = '*',
        public readonly bool|string $rule = 'auth',
    ) {}
}
