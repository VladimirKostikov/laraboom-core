<?php

namespace LaraBoom\Schema;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use LaraBoom\Attributes\Account as AccountAttribute;
use LaraBoom\Attributes\Migrate;
use LaraBoom\Contracts\ResourceDefinition;
use LaraBoom\Definition\Field;
use LaraBoom\Registry\ResourceRegistry;
use ReflectionClass;

/**
 * @phpstan-type ColumnReport array{
 *     name: string,
 *     status: 'ok'|'missing'|'extra'|'mismatch',
 *     field: ?string,
 *     expected: ?array{type: string, nullable: bool, default: mixed},
 *     actual: ?array{type: string, nullable: bool, default: mixed}
 * }
 * @phpstan-type TableReport array{
 *     resource: string,
 *     class: class-string,
 *     table: string,
 *     migrate: bool,
 *     timestamps: bool,
 *     soft_deletes: bool,
 *     exists: bool,
 *     status: 'synced'|'missing'|'drift'|'extra'|'skipped',
 *     rows: int,
 *     seeds: int,
 *     columns: list<ColumnReport>
 * }
 */
final class SchemaInspector
{
    public function __construct(
        private readonly ResourceRegistry $registry,
    ) {}

    /**
     * @return list<TableReport>
     */
    public function all(): array
    {
        $reports = [];

        foreach ($this->migrateDefinitions() as $definition) {
            $reports[] = $this->inspect($definition);
        }

        return $reports;
    }

    /**
     * @return TableReport
     */
    public function for(string $resource): array
    {
        return $this->inspect($this->registry->get($resource));
    }

    /**
     * @return TableReport
     */
    public function inspect(ResourceDefinition $definition): array
    {
        $migrate = $this->migrateAttribute($definition);
        $table = $definition->table();
        $exists = $migrate !== null && Schema::hasTable($table);
        $expected = $migrate === null ? [] : $this->expectedColumns($definition, $migrate);
        $actual = $exists ? $this->actualColumns($table) : [];
        $columns = $this->diffColumns($expected, $actual);
        $status = $this->tableStatus($migrate !== null, $exists, $columns);
        $rows = 0;
        $seeds = count($definition->resolvedSeeds());

        if ($exists) {
            try {
                $rows = (int) $definition->query()->count();
            } catch (\Throwable) {
                $rows = (int) DB::table($table)->count();
            }
        }

        return [
            'resource' => $definition->name(),
            'class' => $definition::class,
            'table' => $table,
            'migrate' => $migrate !== null,
            'timestamps' => $migrate?->timestamps ?? false,
            'soft_deletes' => $migrate?->softDeletes ?? false,
            'exists' => $exists,
            'status' => $status,
            'rows' => $rows,
            'seeds' => $seeds,
            'columns' => $columns,
        ];
    }

    /**
     * @return list<ResourceDefinition>
     */
    public function migrateDefinitions(bool $reverse = false): array
    {
        $definitions = [];

        foreach ($this->registry->all() as $definition) {
            if ($this->migrateAttribute($definition) !== null) {
                $definitions[] = $definition;
            }
        }

        $ordered = $this->orderByLinks($definitions);

        return $reverse ? array_reverse($ordered) : $ordered;
    }

    public function migrateAttribute(ResourceDefinition $definition): ?Migrate
    {
        $attributes = (new ReflectionClass($definition))->getAttributes(Migrate::class);

        if ($attributes === []) {
            return null;
        }

        return $attributes[0]->newInstance();
    }

    /**
     * @return array<string, array{type: string, nullable: bool, default: mixed, field: ?string}>
     */
    public function expectedColumns(ResourceDefinition $definition, Migrate $migrate): array
    {
        $columns = [
            'id' => [
                'type' => 'bigint',
                'nullable' => false,
                'default' => null,
                'field' => 'id',
            ],
        ];

        foreach ($definition->fields() as $field) {
            $columns[$field->name] = [
                'type' => $this->expectedSqlType($field),
                'nullable' => $this->expectedNullable($field),
                'default' => $field->default,
                'field' => $field->type,
            ];
        }

        if ($migrate->timestamps) {
            $columns['created_at'] = [
                'type' => 'datetime',
                'nullable' => true,
                'default' => null,
                'field' => 'timestamp',
            ];
            $columns['updated_at'] = [
                'type' => 'datetime',
                'nullable' => true,
                'default' => null,
                'field' => 'timestamp',
            ];
        }

        if ($migrate->softDeletes) {
            $columns['deleted_at'] = [
                'type' => 'datetime',
                'nullable' => true,
                'default' => null,
                'field' => 'softDeletes',
            ];
        }

        if ((new ReflectionClass($definition))->getAttributes(AccountAttribute::class) !== []) {
            $columns['email_verified_at'] = [
                'type' => 'datetime',
                'nullable' => true,
                'default' => null,
                'field' => 'account',
            ];
            $columns['remember_token'] = [
                'type' => 'string',
                'nullable' => true,
                'default' => null,
                'field' => 'account',
            ];
        }

        return $columns;
    }

    /**
     * Protected system columns that prune must keep even if not in fields().
     *
     * @return list<string>
     */
    public function protectedColumns(ResourceDefinition $definition): array
    {
        $migrate = $this->migrateAttribute($definition);
        $names = ['id'];

        if ($migrate?->timestamps) {
            $names[] = 'created_at';
            $names[] = 'updated_at';
        }

        if ($migrate?->softDeletes) {
            $names[] = 'deleted_at';
        }

        foreach ($definition->fields() as $field) {
            $names[] = $field->name;
        }

        if ((new ReflectionClass($definition))->getAttributes(AccountAttribute::class) !== []) {
            $names = [...$names, 'email_verified_at', 'remember_token'];
        }

        return $names;
    }

    private function expectedNullable(Field $field): bool
    {
        if ($field->isRequired() || $field->default !== null) {
            return false;
        }

        return true;
    }

    private function expectedSqlType(Field $field): string
    {
        return match ($field->columnType()) {
            'text' => 'text',
            'integer' => $field->type === 'link' ? 'bigint' : 'integer',
            'boolean' => 'boolean',
            'date' => 'date',
            default => 'string',
        };
    }

    /**
     * @return array<string, array{type: string, nullable: bool, default: mixed}>
     */
    private function actualColumns(string $table): array
    {
        $columns = [];

        foreach (Schema::getColumns($table) as $column) {
            $columns[$column['name']] = [
                'type' => strtolower((string) ($column['type_name'] ?? $column['type'] ?? 'unknown')),
                'nullable' => (bool) ($column['nullable'] ?? false),
                'default' => $column['default'] ?? null,
            ];
        }

        return $columns;
    }

    /**
     * @param  array<string, array{type: string, nullable: bool, default: mixed, field: ?string}>  $expected
     * @param  array<string, array{type: string, nullable: bool, default: mixed}>  $actual
     * @return list<ColumnReport>
     */
    private function diffColumns(array $expected, array $actual): array
    {
        $names = array_values(array_unique([...array_keys($expected), ...array_keys($actual)]));
        sort($names);
        $columns = [];

        foreach ($names as $name) {
            $want = $expected[$name] ?? null;
            $have = $actual[$name] ?? null;

            if ($want !== null && $have === null) {
                $columns[] = [
                    'name' => $name,
                    'status' => 'missing',
                    'field' => $want['field'],
                    'expected' => [
                        'type' => $want['type'],
                        'nullable' => $want['nullable'],
                        'default' => $want['default'],
                    ],
                    'actual' => null,
                ];

                continue;
            }

            if ($want === null && $have !== null) {
                $columns[] = [
                    'name' => $name,
                    'status' => 'extra',
                    'field' => null,
                    'expected' => null,
                    'actual' => $have,
                ];

                continue;
            }

            $match = $this->typesCompatible($want['type'], $have['type']);

            $columns[] = [
                'name' => $name,
                'status' => $match ? 'ok' : 'mismatch',
                'field' => $want['field'],
                'expected' => [
                    'type' => $want['type'],
                    'nullable' => $want['nullable'],
                    'default' => $want['default'],
                ],
                'actual' => $have,
            ];
        }

        return $columns;
    }

    private function typesCompatible(string $expected, string $actual): bool
    {
        $actual = strtolower($actual);
        $expected = strtolower($expected);

        $aliases = [
            'string' => ['string', 'varchar', 'nvarchar', 'character varying'],
            'text' => ['text', 'longtext', 'mediumtext', 'clob'],
            'integer' => ['integer', 'int', 'int4', 'mediumint', 'smallint'],
            'bigint' => ['bigint', 'int8', 'integer', 'int'],
            'boolean' => ['boolean', 'bool', 'tinyint'],
            'date' => ['date'],
            'datetime' => ['datetime', 'timestamp', 'timestamptz'],
        ];

        return in_array($actual, $aliases[$expected] ?? [$expected], true);
    }

    /**
     * @param  list<ColumnReport>  $columns
     */
    private function tableStatus(bool $migrate, bool $exists, array $columns): string
    {
        if (! $migrate) {
            return 'skipped';
        }

        if (! $exists) {
            return 'missing';
        }

        $statuses = array_column($columns, 'status');

        if (in_array('missing', $statuses, true) || in_array('mismatch', $statuses, true)) {
            return 'drift';
        }

        if (in_array('extra', $statuses, true)) {
            return 'extra';
        }

        return 'synced';
    }

    /**
     * @param  list<ResourceDefinition>  $definitions
     * @return list<ResourceDefinition>
     */
    public function orderByLinks(array $definitions): array
    {
        $byName = [];
        $deps = [];

        foreach ($definitions as $definition) {
            $byName[$definition->name()] = $definition;
            $deps[$definition->name()] = [];
        }

        foreach ($definitions as $definition) {
            foreach ($definition->fields() as $field) {
                if ($field->type !== 'link' || $field->related === null) {
                    continue;
                }

                $target = (new $field->related)->name();

                if (isset($byName[$target])) {
                    $deps[$definition->name()][] = $target;
                }
            }
        }

        $ordered = [];
        $visited = [];

        $visit = function (string $name) use (&$visit, &$ordered, &$visited, $deps, $byName): void {
            if (isset($visited[$name])) {
                return;
            }

            $visited[$name] = true;

            foreach ($deps[$name] ?? [] as $dependency) {
                $visit($dependency);
            }

            if (isset($byName[$name])) {
                $ordered[] = $byName[$name];
            }
        };

        foreach (array_keys($byName) as $name) {
            $visit($name);
        }

        return $ordered;
    }
}
