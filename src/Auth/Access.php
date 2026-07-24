<?php

namespace LaraBoom\Auth;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

final class Access
{
    public static function assert(bool|string|callable $rule, ?Model $model = null, ?object $owner = null): void
    {
        if ($rule === null || $rule === true) {
            return;
        }

        if ($rule === false) {
            throw new AuthorizationException;
        }

        $user = Auth::user();

        if ($rule === 'guest') {
            if ($user !== null) {
                throw new AuthorizationException;
            }

            return;
        }

        if ($rule === 'auth') {
            if ($user === null) {
                throw new AuthorizationException;
            }

            return;
        }

        if ($rule === 'owner') {
            if ($user === null || $model === null || (int) $model->getAttribute('user_id') !== (int) $user->getAuthIdentifier()) {
                throw new AuthorizationException;
            }

            return;
        }

        if (is_string($rule) && $owner !== null && method_exists($owner, $rule)) {
            if (! $owner->{$rule}($user, $model)) {
                throw new AuthorizationException;
            }

            return;
        }

        if (is_callable($rule) && ! $rule($user, $model)) {
            throw new AuthorizationException;
        }

        if (is_string($rule)) {
            throw new AuthorizationException("Unknown allow rule [{$rule}].");
        }
    }
}
