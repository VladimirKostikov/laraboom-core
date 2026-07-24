<?php

namespace LaraBoom\Definition;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use LaraBoom\Attributes\Account as AccountAttribute;
use LaraBoom\Attributes\Allow;
use LaraBoom\Attributes\Migrate;
use LaraBoom\Attributes\Seed;
use LaraBoom\Attributes\With;
use LaraBoom\Concerns\DiscoversHttpRoutes;
use LaraBoom\Concerns\RunsRoutes;
use LaraBoom\Contracts\ResourceDefinition;
use LaraBoom\Model\AuthUser;
use LaraBoom\Model\ResourceModel;
use LaraBoom\Runtime\SeedFactory;
use ReflectionClass;

abstract class Resource implements ResourceDefinition
{
    use DiscoversHttpRoutes;
    use RunsRoutes;

    public function name(): string
    {
        return Str::plural(Str::snake(class_basename($this)));
    }

    public function table(): string
    {
        return $this->name();
    }

    public function model(): ?string
    {
        return null;
    }

    public function newModel(): Model
    {
        if ($this->isAccount()) {
            return AuthUser::fromDefinition($this);
        }

        $custom = $this->model();

        if ($custom) {
            return new $custom;
        }

        return ResourceModel::fromDefinition($this);
    }

    public function isAccount(): bool
    {
        return (new ReflectionClass($this))->getAttributes(AccountAttribute::class) !== [];
    }

    public function softDeletes(): bool
    {
        $attrs = (new ReflectionClass($this))->getAttributes(Migrate::class);

        if ($attrs === []) {
            return false;
        }

        return $attrs[0]->newInstance()->softDeletes;
    }

    public function query(): Builder
    {
        $query = $this->newModel()->newQuery();

        if ($this->softDeletes()) {
            $query->whereNull($this->table().'.deleted_at');
        }

        foreach ($this->scopeMethods() as $method) {
            $this->{$method}($query);
        }

        $with = $this->eagerLoads();

        if ($with !== []) {
            $query->with($with);
        }

        return $query;
    }

    /**
     * @return list<string>
     */
    public function eagerLoads(): array
    {
        $relations = [];

        foreach ((new ReflectionClass($this))->getAttributes(With::class) as $attribute) {
            foreach ($attribute->newInstance()->relations as $name) {
                $relations[] = $name;
            }
        }

        return array_values(array_unique($relations));
    }

    /**
     * @return list<string>
     */
    private function scopeMethods(): array
    {
        $methods = [];

        foreach ((new ReflectionClass($this))->getMethods() as $method) {
            if ($method->getAttributes(\LaraBoom\Attributes\Scope::class) === []) {
                continue;
            }

            $methods[] = $method->getName();
        }

        return $methods;
    }

    /**
     * @return list<Relation>
     */
    public function relations(): array
    {
        return [];
    }

    /**
     * @return array<string, mixed>
     */
    public function present(Model $model): array
    {
        $data = ['id' => $model->getKey()];

        foreach ($this->fields() as $field) {
            if ($field->type === 'secret') {
                continue;
            }

            $value = $model->{$field->name};
            $data[$field->name] = $value;

            if ($field->type === 'file' && is_string($value) && $value !== '') {
                $data[$field->name.'_url'] = Storage::disk('public')->url($value);
            }

            if ($field->type === 'money') {
                $cents = (int) $value;
                $data[$field->name.'_amount'] = number_format($cents / 100, 2, '.', '');
                $data[$field->name.'_currency'] = $field->currency ?? 'RUB';
            }
        }

        foreach ($this->relations() as $relation) {
            if (! $model->relationLoaded($relation->name)) {
                continue;
            }

            $related = $model->getRelation($relation->name);
            $relatedDefinition = new $relation->to;

            if ($relation->type === 'belongsTo') {
                $data[$relation->name] = $related instanceof Model
                    ? $relatedDefinition->present($related)
                    : null;

                continue;
            }

            $items = $related instanceof Collection ? $related : collect($related);
            $data[$relation->name] = $items
                ->map(fn (Model $item) => $relatedDefinition->present($item))
                ->values()
                ->all();
        }

        if ($model->usesTimestamps()) {
            $data['created_at'] = $model->getAttribute('created_at');
            $data['updated_at'] = $model->getAttribute('updated_at');
        }

        return $data;
    }

    public function operations(): array
    {
        return ['index', 'show', 'store', 'update', 'destroy'];
    }

    public function allows(string $operation): bool
    {
        return in_array($operation, $this->operations(), true);
    }

    /**
     * @return array<string, bool|string|callable>
     */
    public function allow(): array
    {
        $rules = [];

        foreach ((new ReflectionClass($this))->getAttributes(Allow::class) as $attribute) {
            $allow = $attribute->newInstance();
            $rules[$allow->action] = $allow->rule;
        }

        return $rules;
    }

    public function fillable(): array
    {
        return array_values(array_map(
            static fn ($field) => $field->name,
            array_filter(
                $this->fields(),
                static fn ($field) => $field->fillable,
            ),
        ));
    }

    public function casts(): array
    {
        $casts = [];

        foreach ($this->fields() as $field) {
            $cast = $field->cast();

            if ($cast !== null) {
                $casts[$field->name] = $cast;
            }
        }

        return $casts;
    }

    public function validationRules(string $operation): array
    {
        $rules = [];
        $table = $this->table();

        foreach ($this->fields() as $field) {
            if (! $field->fillable) {
                continue;
            }

            foreach ($field->validationRules($operation) as $name => $fieldRules) {
                $rules[$name] = array_map(
                    static function (mixed $rule) use ($table): mixed {
                        if (is_string($rule) && str_contains($rule, '{table}')) {
                            return str_replace('{table}', $table, $rule);
                        }

                        return $rule;
                    },
                    $fieldRules,
                );
            }
        }

        return $rules;
    }

    public function defaults(): array
    {
        $defaults = [];

        foreach ($this->fields() as $field) {
            if ($field->default !== null) {
                $defaults[$field->name] = $field->default;
            }
        }

        return $defaults;
    }

    /**
     * @return list<Route|RouteGroup>
     */
    public function routes(): array
    {
        return $this->attributedRoutes();
    }

    public function seeds(): array|Examples
    {
        return [];
    }

    public function resolvedSeeds(): array
    {
        $seeds = $this->seeds();

        if ($seeds instanceof Examples) {
            $resolved = $seeds->resolve($this);

            if ($resolved !== []) {
                return $resolved;
            }
        } elseif ($seeds !== []) {
            return (new Examples($seeds))->resolve($this);
        }

        $seed = $this->seedAttribute();

        if ($seed === null) {
            return [];
        }

        return SeedFactory::make($this, $seed->count);
    }

    protected function seedAttribute(): ?Seed
    {
        $attributes = (new ReflectionClass($this))->getAttributes(Seed::class);

        if ($attributes === []) {
            return null;
        }

        return $attributes[0]->newInstance();
    }
}
