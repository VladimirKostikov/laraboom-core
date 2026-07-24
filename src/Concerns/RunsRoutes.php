<?php

namespace LaraBoom\Concerns;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LaraBoom\Attributes\Allow;
use LaraBoom\Attributes\Atomic;
use LaraBoom\Attributes\Check;
use LaraBoom\Auth\Access;
use LaraBoom\Contracts\RouteHandler;
use LaraBoom\Definition\Route;
use LaraBoom\Http\Validated;
use ReflectionMethod;
use ReflectionNamedType;

trait RunsRoutes
{
    public function run(Route $route, Request $request): mixed
    {
        $handler = $route->handler;

        if ($handler === null) {
            throw new InvalidArgumentException('Route handler is missing.');
        }

        if (is_array($handler)) {
            return $this->runCallableHandler($handler, $request);
        }

        if (is_string($handler)) {
            if (method_exists($this, $handler)) {
                $this->applyAllow($this, $handler);

                return $this->invokeChecked($this, $handler, $request);
            }

            if (class_exists($handler)) {
                return $this->runClassHandler($handler, $request);
            }

            throw new InvalidArgumentException(
                'Route handler ['.$handler.'] is not a method on '.static::class.' or a class.',
            );
        }

        if ($handler instanceof Closure) {
            return $handler->bindTo($this, $this)($request);
        }

        throw new InvalidArgumentException('Route handler must be a method name, [Class, method], class, or closure.');
    }

    /**
     * @param  array{0: class-string, 1: string}  $handler
     */
    private function runCallableHandler(array $handler, Request $request): mixed
    {
        if (count($handler) !== 2 || ! is_string($handler[0]) || ! is_string($handler[1])) {
            throw new InvalidArgumentException('Route handler array must be [ClassName::class, \'method\'].');
        }

        [$class, $method] = $handler;
        $instance = app()->make($class);

        if (! method_exists($instance, $method)) {
            throw new InvalidArgumentException("Route handler method [{$class}::{$method}] does not exist.");
        }

        $this->applyAllow($instance, $method);

        return $this->invokeChecked($instance, $method, $request, $this);
    }

    private function runClassHandler(string $handler, Request $request): mixed
    {
        $instance = app()->make($handler);

        if ($instance instanceof RouteHandler) {
            return $instance->handle($request, $this);
        }

        if (is_callable($instance)) {
            return $instance($request, $this);
        }

        throw new InvalidArgumentException(
            "Route handler [{$handler}] must implement RouteHandler or be invokable.",
        );
    }

    private function applyAllow(object $instance, string $method): void
    {
        $attrs = (new ReflectionMethod($instance, $method))->getAttributes(Allow::class);

        foreach ($attrs as $attribute) {
            $allow = $attribute->newInstance();
            $rule = $this->methodAllowRule($allow);
            Access::assert($rule, owner: $instance);
        }
    }

    private function methodAllowRule(Allow $allow): bool|string
    {
        $builtins = ['auth', 'guest', 'owner', 'true', 'false'];

        if ($allow->action !== '*' && in_array($allow->action, $builtins, true) && $allow->rule === 'auth') {
            return match ($allow->action) {
                'true' => true,
                'false' => false,
                default => $allow->action,
            };
        }

        return $allow->rule;
    }

    private function invokeChecked(object $instance, string $method, Request $request, mixed $path = null): mixed
    {
        $data = $this->applyCheck($instance, $method, $request);
        $reflection = new ReflectionMethod($instance, $method);
        $args = [];

        foreach ($reflection->getParameters() as $parameter) {
            $type = $parameter->getType();
            $name = $parameter->getName();

            if ($type instanceof ReflectionNamedType && $type->getName() === Request::class) {
                $args[] = $request;

                continue;
            }

            if ($type instanceof ReflectionNamedType && $type->getName() === Validated::class) {
                $args[] = Validated::from($data ?? []);

                continue;
            }

            if ($name === 'data' || $name === 'validated' || ($type instanceof ReflectionNamedType && $type->getName() === 'array' && $data !== null)) {
                $args[] = $data ?? [];

                continue;
            }

            if ($path !== null && $parameter->getPosition() === 1 && ! $type instanceof ReflectionNamedType) {
                $args[] = $path;

                continue;
            }

            if ($path !== null && $type instanceof ReflectionNamedType && is_a($path, $type->getName())) {
                $args[] = $path;

                continue;
            }

            $routeValue = $request->route($name);

            if ($routeValue !== null) {
                $args[] = $routeValue;

                continue;
            }

            if ($parameter->isDefaultValueAvailable()) {
                $args[] = $parameter->getDefaultValue();

                continue;
            }

            $args[] = null;
        }

        $call = function () use ($instance, $method, $args, $request) {
            if ($args === []) {
                return $instance->{$method}($request);
            }

            return $instance->{$method}(...$args);
        };

        if ($reflection->getAttributes(Atomic::class) !== []) {
            return DB::transaction($call);
        }

        return $call();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function applyCheck(object $instance, string $method, Request $request): ?array
    {
        $attrs = (new ReflectionMethod($instance, $method))->getAttributes(Check::class);

        if ($attrs === []) {
            return null;
        }

        return $request->validate($attrs[0]->newInstance()->rules);
    }
}
