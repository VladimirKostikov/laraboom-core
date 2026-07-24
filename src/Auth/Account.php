<?php

namespace LaraBoom\Auth;

use LaraBoom\Contracts\ResourceDefinition;
use LaraBoom\Model\AuthUser;

final class Account
{
    private static ?ResourceDefinition $definition = null;

    public static function bind(ResourceDefinition $definition): void
    {
        self::$definition = $definition;

        config([
            'auth.providers.users.model' => AuthUser::class,
        ]);
    }

    public static function definition(): ?ResourceDefinition
    {
        return self::$definition;
    }

    public static function forget(): void
    {
        self::$definition = null;
    }
}
