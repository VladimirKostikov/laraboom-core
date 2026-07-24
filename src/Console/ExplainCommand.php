<?php

namespace LaraBoom\Console;

use Illuminate\Console\Command;
use LaraBoom\Attributes\Filter;
use LaraBoom\Attributes\With;
use LaraBoom\Definition\Boom;
use LaraBoom\Registry\ResourceRegistry;
use LaraBoom\Registry\RouteRegistry;
use LaraBoom\Support\RouteTree;
use ReflectionClass;
use ReflectionMethod;

final class ExplainCommand extends Command
{
    protected $signature = 'explain {resource : Resource name, e.g. products}';

    protected $description = 'Explain a resource: fields, allow, filters, relations, routes';

    public function handle(ResourceRegistry $resources, RouteRegistry $routes, Boom $app): int
    {
        $name = (string) $this->argument('resource');

        if (! $resources->has($name)) {
            $this->error("Unknown resource [{$name}].");

            return self::FAILURE;
        }

        $definition = $resources->get($name);
        $class = $definition::class;

        $this->newLine();
        $this->info("{$name}  ({$class})");
        $this->line('table: '.$definition->table());
        $this->newLine();

        $this->line('<fg=yellow>fields</>');
        foreach ($definition->fields() as $field) {
            $flags = array_filter([
                $field->type,
                $field->filterable ? 'filter' : null,
                $field->sortable ? 'sort' : null,
                $field->unique ? 'unique' : null,
                $field->previous !== null ? 'was:'.$field->previous : null,
                $field->currency !== null ? 'currency:'.$field->currency : null,
            ]);
            $this->line('  · '.$field->name.'  '.implode(' ', $flags));
        }

        $allow = $definition->allow();
        $this->newLine();
        $this->line('<fg=yellow>allow</>');
        if ($allow === []) {
            $this->line('  · (open)');
        } else {
            foreach ($allow as $action => $rule) {
                $this->line('  · '.$action.' → '.(is_bool($rule) ? ($rule ? 'true' : 'false') : $rule));
            }
        }

        $with = [];
        foreach ((new ReflectionClass($definition))->getAttributes(With::class) as $attribute) {
            $with = [...$with, ...$attribute->newInstance()->relations];
        }
        $this->newLine();
        $this->line('<fg=yellow>with</>');
        $this->line($with === [] ? '  · (none)' : '  · '.implode(', ', $with));

        $this->newLine();
        $this->line('<fg=yellow>relations</>');
        $rels = $definition->relations();
        if ($rels === []) {
            $this->line('  · (none)');
        } else {
            foreach ($rels as $relation) {
                $this->line("  · {$relation->name} {$relation->type} → {$relation->to}");
            }
        }

        $this->newLine();
        $this->line('<fg=yellow>filters</>');
        $filters = [];
        foreach ((new ReflectionClass($definition))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            $attrs = $method->getAttributes(Filter::class);
            if ($attrs === []) {
                continue;
            }
            $as = $attrs[0]->newInstance()->as ?? $method->getName();
            $filters[] = "{$as} → {$method->getName()}()";
        }
        foreach ($definition->fields() as $field) {
            if ($field->filterable) {
                $filters[] = $field->name.' (field)';
            }
        }
        if ($filters === []) {
            $this->line('  · (none)');
        } else {
            foreach ($filters as $filter) {
                $this->line('  · '.$filter);
            }
        }

        $this->newLine();
        $this->line('<fg=yellow>routes</>');
        foreach (['index', 'show', 'store', 'update', 'destroy'] as $op) {
            if ($definition->allows($op)) {
                $this->line('  · CRUD '.$op);
            }
        }
        foreach (RouteTree::flatten($definition->routes()) as $route) {
            $relative = trim($route->uri, '/');
            $this->line('  · '.implode('|', $route->methods).' '.$app->apiUri($definition->name().($relative !== '' ? '/'.$relative : '')));
        }

        $this->newLine();

        return self::SUCCESS;
    }
}
