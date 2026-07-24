<?php

namespace LaraBoom\Runtime;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use LaraBoom\Attributes\Atomic;
use LaraBoom\Attributes\Created;
use LaraBoom\Attributes\Creating;
use LaraBoom\Attributes\Deleted;
use LaraBoom\Attributes\Deleting;
use LaraBoom\Attributes\Saved;
use LaraBoom\Attributes\Saving;
use LaraBoom\Attributes\Updated;
use LaraBoom\Attributes\Updating;
use LaraBoom\Contracts\ResourceDefinition;
use ReflectionClass;
use ReflectionMethod;

final class ModelHooks
{
    /**
     * @var array<class-string, array<string, list<array{method: string, atomic: bool}>>>
     */
    private array $cache = [];

    public function dispatch(ResourceDefinition $definition, string $event, Model $model): void
    {
        foreach ($this->methods($definition, $event) as $hook) {
            $call = fn () => $definition->{$hook['method']}($model);

            if ($hook['atomic']) {
                DB::transaction($call);

                continue;
            }

            $call();
        }
    }

    /**
     * @return list<array{method: string, atomic: bool}>
     */
    private function methods(ResourceDefinition $definition, string $event): array
    {
        $class = $definition::class;
        $map = $this->cache[$class] ??= $this->scan($class);

        return $map[$event] ?? [];
    }

    /**
     * @param  class-string  $class
     * @return array<string, list<array{method: string, atomic: bool}>>
     */
    private function scan(string $class): array
    {
        $attributes = [
            'creating' => Creating::class,
            'created' => Created::class,
            'updating' => Updating::class,
            'updated' => Updated::class,
            'saving' => Saving::class,
            'saved' => Saved::class,
            'deleting' => Deleting::class,
            'deleted' => Deleted::class,
        ];

        $map = [];
        $reflection = new ReflectionClass($class);

        foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if ($method->getDeclaringClass()->getName() !== $class) {
                continue;
            }

            $atomic = $method->getAttributes(Atomic::class) !== [];

            foreach ($attributes as $event => $attribute) {
                if ($method->getAttributes($attribute) === []) {
                    continue;
                }

                $map[$event][] = [
                    'method' => $method->getName(),
                    'atomic' => $atomic,
                ];
            }
        }

        return $map;
    }
}
