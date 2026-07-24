<?php

namespace LaraBoom\Model;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation as EloquentRelation;
use LaraBoom\Contracts\ResourceDefinition;
use LaraBoom\Definition\Relation;
use LaraBoom\Runtime\ModelHooks;

class ResourceModel extends Model
{
    protected $guarded = [];

    private ?ResourceDefinition $resourceDefinition = null;

    protected static function booted(): void
    {
        foreach (['creating', 'created', 'updating', 'updated', 'saving', 'saved', 'deleting', 'deleted'] as $event) {
            static::$event(function (self $model) use ($event): void {
                $definition = $model->resourceDefinition;

                if ($definition === null || ! app()->bound(ModelHooks::class)) {
                    return;
                }

                app(ModelHooks::class)->dispatch($definition, $event, $model);
            });
        }
    }

    public static function fromDefinition(ResourceDefinition $definition): static
    {
        $model = new static;
        $model->applyDefinition($definition);

        return $model;
    }

    public function applyDefinition(ResourceDefinition $definition): void
    {
        $this->resourceDefinition = $definition;
        $this->setTable($definition->table());
        $this->fillable($definition->fillable());
        $this->mergeCasts($definition->casts());
    }

    public function definition(): ?ResourceDefinition
    {
        return $this->resourceDefinition;
    }

    public function newInstance($attributes = [], $exists = false): static
    {
        $model = parent::newInstance($attributes, $exists);

        if ($this->resourceDefinition) {
            $model->applyDefinition($this->resourceDefinition);
        }

        return $model;
    }

    public function newQuery(): Builder
    {
        $query = parent::newQuery();

        if ($this->resourceDefinition) {
            $query->getModel()->applyDefinition($this->resourceDefinition);
        }

        return $query;
    }

    public function delete()
    {
        if ($this->resourceDefinition?->softDeletes()) {
            $this->deleted_at = $this->freshTimestamp();

            return $this->save();
        }

        return parent::delete();
    }

    public function __call($method, $parameters)
    {
        $relation = $this->findRelation($method);

        if ($relation !== null) {
            return $this->resolveRelation($relation);
        }

        return parent::__call($method, $parameters);
    }

    private function findRelation(string $name): ?Relation
    {
        if ($this->resourceDefinition === null || ! method_exists($this->resourceDefinition, 'relations')) {
            return null;
        }

        foreach ($this->resourceDefinition->relations() as $relation) {
            if ($relation->name === $name) {
                return $relation;
            }
        }

        return null;
    }

    private function resolveRelation(Relation $relation): EloquentRelation
    {
        $instance = (new $relation->to)->newModel();

        return match ($relation->type) {
            'belongsTo' => $this->newBelongsTo(
                $instance->newQuery(),
                $this,
                $relation->foreignKey,
                $relation->ownerKey,
                $relation->name,
            ),
            'hasMany' => $this->newHasMany(
                $instance->newQuery(),
                $this,
                $instance->getTable().'.'.$relation->foreignKey,
                $relation->ownerKey,
            ),
            default => throw new \InvalidArgumentException("Unknown relation type [{$relation->type}]."),
        };
    }
}
