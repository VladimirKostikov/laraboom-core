<?php

namespace LaraBoom\Concerns;

use LaraBoom\Attributes\Delete;
use LaraBoom\Attributes\Get;
use LaraBoom\Attributes\Idempotent;
use LaraBoom\Attributes\Patch;
use LaraBoom\Attributes\Post;
use LaraBoom\Attributes\Put;
use LaraBoom\Attributes\Throttle;
use LaraBoom\Definition\Route;
use ReflectionClass;
use ReflectionMethod;

trait DiscoversHttpRoutes
{
    /**
     * @return list<Route>
     */
    protected function attributedRoutes(): array
    {
        $verbs = [
            Get::class => ['GET'],
            Post::class => ['POST'],
            Put::class => ['PUT'],
            Patch::class => ['PATCH'],
            Delete::class => ['DELETE'],
        ];

        $routes = [];
        $class = new ReflectionClass($this);

        foreach ($class->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if ($method->isStatic() || $method->getDeclaringClass()->getName() !== $class->getName()) {
                continue;
            }

            $extra = [];

            foreach ($method->getAttributes(Throttle::class) as $attribute) {
                $extra[] = $attribute->newInstance()->middleware();
            }

            foreach ($method->getAttributes(Idempotent::class) as $attribute) {
                $extra[] = $attribute->newInstance()->middleware();
            }

            foreach ($verbs as $attribute => $methods) {
                foreach ($method->getAttributes($attribute) as $reflectionAttribute) {
                    $http = $reflectionAttribute->newInstance();
                    $only = $http->only === null ? [] : array_values((array) $http->only);
                    $routes[] = new Route(
                        $methods,
                        '/'.trim($http->uri, '/'),
                        $method->getName(),
                        array_values(array_unique([...$only, ...$extra])),
                        $http->name,
                    );
                }
            }
        }

        return $routes;
    }
}
