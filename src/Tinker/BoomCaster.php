<?php

namespace LaraBoom\Tinker;

use LaraBoom\Contracts\ResourceDefinition;
use LaraBoom\Definition\Field;
use LaraBoom\Definition\Relation;
use LaraBoom\Model\ResourceModel;
use Symfony\Component\VarDumper\Caster\Caster;
use Symfony\Component\VarDumper\Cloner\Stub;

final class BoomCaster
{
    public static function castResource(ResourceDefinition $resource, array $a, Stub $stub, bool $isNested): array
    {
        $fields = array_map(
            static fn (Field $field): string => self::fieldLabel($field),
            $resource->fields(),
        );

        $relations = method_exists($resource, 'relations')
            ? array_map(
                static fn (Relation $relation): string => "{$relation->name}:{$relation->type}",
                $resource->relations(),
            )
            : [];

        return $a + [
            Caster::PREFIX_VIRTUAL.'name' => $resource->name(),
            Caster::PREFIX_VIRTUAL.'table' => $resource->table(),
            Caster::PREFIX_VIRTUAL.'class' => $resource::class,
            Caster::PREFIX_VIRTUAL.'fields' => $fields,
            Caster::PREFIX_VIRTUAL.'relations' => $relations,
            Caster::PREFIX_VIRTUAL.'seeds' => count($resource->resolvedSeeds()),
            Caster::PREFIX_VIRTUAL.'softDeletes' => method_exists($resource, 'softDeletes') && $resource->softDeletes(),
        ];
    }

    public static function castResourceModel(ResourceModel $model, array $a, Stub $stub, bool $isNested): array
    {
        $definition = $model->definition();

        $extra = [
            Caster::PREFIX_VIRTUAL.'table' => $model->getTable(),
        ];

        if ($definition !== null) {
            $extra[Caster::PREFIX_VIRTUAL.'resource'] = $definition->name();
            $extra[Caster::PREFIX_VIRTUAL.'present'] = $definition->present($model);
        }

        return $a + $extra;
    }

    public static function castField(Field $field, array $a, Stub $stub, bool $isNested): array
    {
        return $a + [
            Caster::PREFIX_VIRTUAL.'name' => $field->name,
            Caster::PREFIX_VIRTUAL.'type' => $field->type,
            Caster::PREFIX_VIRTUAL.'sql' => $field->columnType(),
            Caster::PREFIX_VIRTUAL.'rules' => $field->rules,
            Caster::PREFIX_VIRTUAL.'default' => $field->default,
            Caster::PREFIX_VIRTUAL.'related' => $field->related,
        ];
    }

    public static function castRelation(Relation $relation, array $a, Stub $stub, bool $isNested): array
    {
        return $a + [
            Caster::PREFIX_VIRTUAL.'name' => $relation->name,
            Caster::PREFIX_VIRTUAL.'type' => $relation->type,
            Caster::PREFIX_VIRTUAL.'to' => $relation->to,
            Caster::PREFIX_VIRTUAL.'foreignKey' => $relation->foreignKey,
            Caster::PREFIX_VIRTUAL.'ownerKey' => $relation->ownerKey,
        ];
    }

    private static function fieldLabel(Field $field): string
    {
        $bits = ["{$field->name}:{$field->type}"];

        if ($field->default !== null) {
            $bits[] = 'default='.json_encode($field->default);
        }

        if ($field->related !== null) {
            $bits[] = '→ '.class_basename($field->related);
        }

        return implode(' ', $bits);
    }
}
