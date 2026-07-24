<?php

namespace LaraBoom\Auth;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use LaraBoom\Registry\ResourceRegistry;

final class GateRegistrar
{
    public function register(ResourceRegistry $registry): void
    {
        foreach ($registry->all() as $definition) {
            foreach ($definition->allow() as $action => $rule) {
                $ability = $definition->name().'.'.$action;

                Gate::define($ability, function (?object $user = null) use ($rule, $definition): bool {
                    try {
                        Access::assert($rule, null, $definition);

                        return true;
                    } catch (AuthorizationException) {
                        return false;
                    }
                });
            }
        }
    }
}
