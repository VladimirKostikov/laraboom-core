<?php

namespace LaraBoom\Definition;

use LaraBoom\Contracts\ResourceDefinition;
use Illuminate\Support\Str;

final class Relation
{
    /**
     * @param  class-string<ResourceDefinition>  $to
     */
    public function __construct(
        public readonly string $name,
        public readonly string $type,
        public readonly string $to,
        public readonly string $foreignKey,
        public readonly string $ownerKey = 'id',
    ) {}

    /**
     * @param  class-string<ResourceDefinition>  $to
     */
    public static function belongsTo(string $name, string $to, ?string $foreignKey = null): self
    {
        return new self(
            $name,
            'belongsTo',
            $to,
            $foreignKey ?? Str::snake(class_basename($to)).'_id',
        );
    }

    /**
     * @param  class-string<ResourceDefinition>  $to
     */
    public static function hasMany(string $name, string $to, string $foreignKey): self
    {
        return new self($name, 'hasMany', $to, $foreignKey);
    }
}
