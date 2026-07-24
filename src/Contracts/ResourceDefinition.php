<?php

namespace LaraBoom\Contracts;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use LaraBoom\Definition\Field;

interface ResourceDefinition
{
    public function name(): string;

    public function table(): string;

    /**
     * @return class-string<Model>|null
     */
    public function model(): ?string;

    public function newModel(): Model;

    public function query(): Builder;

    public function softDeletes(): bool;

    /**
     * @return list<\LaraBoom\Definition\Relation>
     */
    public function relations(): array;

    /**
     * @return array<string, mixed>
     */
    public function present(Model $model): array;

    /**
     * @return list<Field>
     */
    public function fields(): array;

    /**
     * @return list<string>
     */
    public function operations(): array;

    public function allows(string $operation): bool;

    /**
     * @return array<string, bool|string|callable>
     */
    public function allow(): array;

    /**
     * @return list<string>
     */
    public function fillable(): array;

    /**
     * @return array<string, string>
     */
    public function casts(): array;

    /**
     * @return array<string, mixed>
     */
    public function validationRules(string $operation): array;

    /**
     * @return array<string, mixed>
     */
    public function defaults(): array;

    /**
     * @return list<\LaraBoom\Definition\Route|\LaraBoom\Definition\RouteGroup>
     */
    public function routes(): array;

    /**
     * @return list<array<string, mixed>>|\LaraBoom\Definition\Examples
     */
    public function seeds(): array|\LaraBoom\Definition\Examples;

    /**
     * @return list<array<string, mixed>>
     */
    public function resolvedSeeds(): array;
}
