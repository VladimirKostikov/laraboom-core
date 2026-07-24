<?php

namespace LaraBoom\Runtime;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use LaraBoom\Attributes\Filter;
use LaraBoom\Contracts\ResourceDefinition;
use ReflectionClass;
use ReflectionMethod;

final class ListQuery
{
    public function apply(ResourceDefinition $definition, Builder $query, Request $request): Builder
    {
        $this->applyFieldFilters($definition, $query, $request);
        $this->applyMethodFilters($definition, $query, $request);
        $this->applySort($definition, $query, $request);

        return $query;
    }

    private function applyFieldFilters(ResourceDefinition $definition, Builder $query, Request $request): void
    {
        foreach ($definition->fields() as $field) {
            if (! $field->filterable || ! $request->filled($field->name)) {
                continue;
            }

            $query->where($definition->table().'.'.$field->name, $request->query($field->name));
        }
    }

    private function applyMethodFilters(ResourceDefinition $definition, Builder $query, Request $request): void
    {
        foreach ((new ReflectionClass($definition))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            $attrs = $method->getAttributes(Filter::class);

            if ($attrs === []) {
                continue;
            }

            $as = $attrs[0]->newInstance()->as ?? $method->getName();

            if (! $request->filled($as)) {
                continue;
            }

            $definition->{$method->getName()}($query, $request->query($as));
        }
    }

    private function applySort(ResourceDefinition $definition, Builder $query, Request $request): void
    {
        $sort = $request->query('sort');

        if (! is_string($sort) || $sort === '') {
            $query->latest($definition->table().'.id');

            return;
        }

        $sortable = [];

        foreach ($definition->fields() as $field) {
            if ($field->sortable) {
                $sortable[$field->name] = true;
            }
        }

        $applied = false;

        foreach (explode(',', $sort) as $piece) {
            $piece = trim($piece);

            if ($piece === '') {
                continue;
            }

            $direction = str_starts_with($piece, '-') ? 'desc' : 'asc';
            $column = ltrim($piece, '-+');

            if (! isset($sortable[$column])) {
                continue;
            }

            $query->orderBy($definition->table().'.'.$column, $direction);
            $applied = true;
        }

        if (! $applied) {
            $query->latest($definition->table().'.id');
        }
    }
}
