<?php

/**
 * LaraBoom shell bootstrap — loaded by `php boom tinker` / `php boom shell`.
 *
 * Shortcuts:
 *   res('products')          → resource definition
 *   products()               → same via dynamic helper if registered
 *   schema() / schema('x')   → schema status report
 *   fire / go / send / note  → author helpers (already autoloaded)
 */

use LaraBoom\Contracts\ResourceDefinition;
use LaraBoom\Registry\ResourceRegistry;
use LaraBoom\Schema\SchemaInspector;

if (! function_exists('res')) {
    function res(string $name): ResourceDefinition
    {
        return app(ResourceRegistry::class)->get($name);
    }
}

if (! function_exists('resources')) {
    /**
     * @return array<string, ResourceDefinition>
     */
    function resources(): array
    {
        return app(ResourceRegistry::class)->all();
    }
}

if (! function_exists('schema')) {
    /**
     * @return array<string, mixed>|list<array<string, mixed>>
     */
    function schema(?string $resource = null): array
    {
        $inspector = app(SchemaInspector::class);

        return $resource === null ? $inspector->all() : $inspector->for($resource);
    }
}
