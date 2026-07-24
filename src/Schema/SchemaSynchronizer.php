<?php

namespace LaraBoom\Schema;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use LaraBoom\Attributes\Account as AccountAttribute;
use LaraBoom\Contracts\ResourceDefinition;
use LaraBoom\Definition\Field;
use LaraBoom\Registry\ResourceRegistry;
use ReflectionClass;

final class SchemaSynchronizer
{
    public function __construct(
        private readonly ResourceRegistry $registry,
        private readonly SchemaInspector $inspector,
    ) {}

    /**
     * @return list<string>
     */
    public function sync(?string $resource = null, bool $dry = false): array
    {
        $definitions = $resource === null
            ? $this->inspector->migrateDefinitions()
            : [$this->registry->get($resource)];

        $messages = [];

        foreach ($definitions as $definition) {
            if ($this->inspector->migrateAttribute($definition) === null) {
                $messages[] = "Skip [{$definition->name()}] (no #[Migrate]).";

                continue;
            }

            $messages = array_merge($messages, $this->syncDefinition($definition, $dry));
        }

        if ($messages === []) {
            $messages[] = 'No resources marked with #[Migrate].';
        }

        return $messages;
    }

    /**
     * @return list<string>
     */
    public function syncDefinition(ResourceDefinition $definition, bool $dry = false): array
    {
        $migrate = $this->inspector->migrateAttribute($definition);

        if ($migrate === null) {
            return [];
        }

        $table = $definition->table();
        $messages = [];

        if (! Schema::hasTable($table)) {
            if ($dry) {
                $messages[] = "[dry] Would create table [{$table}].";

                foreach ($this->inspector->expectedColumns($definition, $migrate) as $name => $column) {
                    $messages[] = "[dry]   + {$name} {$this->formatSpec($column)}";
                }

                return $messages;
            }

            Schema::create($table, function (Blueprint $blueprint) use ($definition, $migrate, $table): void {
                $blueprint->id();

                foreach ($definition->fields() as $field) {
                    $this->addColumn($blueprint, $field);
                }

                if ($this->isAccount($definition)) {
                    $blueprint->timestamp('email_verified_at')->nullable();
                    $blueprint->rememberToken();
                }

                if ($migrate->timestamps) {
                    $blueprint->timestamps();
                }

                if ($migrate->softDeletes) {
                    $blueprint->softDeletes();
                }

                foreach ($definition->fields() as $field) {
                    $this->addIndex($blueprint, $table, $field);
                }

                foreach ($definition->fields() as $field) {
                    $this->addForeign($blueprint, $field);
                }
            });

            $messages[] = "Created table [{$table}].";
            $messages = array_merge($messages, $this->indexMessages($definition, created: true));

            return $messages;
        }

        $messages = array_merge($messages, $this->syncRenames($definition, $dry));

        foreach ($definition->fields() as $field) {
            if (Schema::hasColumn($table, $field->name)) {
                continue;
            }

            if ($dry) {
                $messages[] = "[dry] Would add column [{$table}.{$field->name}] ({$field->type} → {$field->columnType()}).";

                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) use ($field): void {
                $this->addColumn($blueprint, $field);
                $this->addForeign($blueprint, $field);
            });

            $messages[] = "Added column [{$table}.{$field->name}].";
        }

        if ($migrate->softDeletes && ! Schema::hasColumn($table, 'deleted_at')) {
            if ($dry) {
                $messages[] = "[dry] Would add column [{$table}.deleted_at] (softDeletes).";
            } else {
                Schema::table($table, function (Blueprint $blueprint): void {
                    $blueprint->softDeletes();
                });

                $messages[] = "Added column [{$table}.deleted_at].";
            }
        }

        if ($this->isAccount($definition)) {
            if (! Schema::hasColumn($table, 'email_verified_at')) {
                if ($dry) {
                    $messages[] = "[dry] Would add column [{$table}.email_verified_at] (account).";
                } else {
                    Schema::table($table, function (Blueprint $blueprint): void {
                        $blueprint->timestamp('email_verified_at')->nullable();
                    });
                    $messages[] = "Added column [{$table}.email_verified_at].";
                }
            }

            if (! Schema::hasColumn($table, 'remember_token')) {
                if ($dry) {
                    $messages[] = "[dry] Would add column [{$table}.remember_token] (account).";
                } else {
                    Schema::table($table, function (Blueprint $blueprint): void {
                        $blueprint->rememberToken();
                    });
                    $messages[] = "Added column [{$table}.remember_token].";
                }
            }
        }

        if ($migrate->timestamps) {
            foreach (['created_at', 'updated_at'] as $stamp) {
                if (Schema::hasColumn($table, $stamp)) {
                    continue;
                }

                if ($dry) {
                    $messages[] = "[dry] Would add column [{$table}.{$stamp}] (timestamp).";

                    continue;
                }

                Schema::table($table, function (Blueprint $blueprint) use ($stamp): void {
                    if ($stamp === 'created_at') {
                        $blueprint->timestamp('created_at')->nullable();
                    } else {
                        $blueprint->timestamp('updated_at')->nullable();
                    }
                });

                $messages[] = "Added column [{$table}.{$stamp}].";
            }
        }

        $messages = array_merge($messages, $this->syncColumnChanges($definition, $dry));
        $messages = array_merge($messages, $this->syncIndexes($definition, $dry));
        $messages = array_merge($messages, $this->syncForeignKeys($definition, $dry));

        if ($messages === []) {
            $messages[] = "Table [{$table}] is in sync.";
        }

        return $messages;
    }

    /**
     * @return list<string>
     */
    private function syncColumnChanges(ResourceDefinition $definition, bool $dry): array
    {
        $report = $this->inspector->inspect($definition);
        $messages = [];
        $table = $definition->table();

        foreach ($report['columns'] as $column) {
            if ($column['status'] !== 'mismatch' || $column['expected'] === null || $column['actual'] === null) {
                continue;
            }

            $field = $this->fieldByName($definition, $column['name']);

            if ($field === null || in_array($column['name'], ['id', 'created_at', 'updated_at', 'deleted_at'], true)) {
                continue;
            }

            $from = $this->formatSpec($column['actual'] + ['field' => $column['field']]);
            $to = $this->formatSpec($column['expected'] + ['field' => $column['field']]);

            if ($dry) {
                $messages[] = "[dry] Would change column [{$table}.{$field->name}] {$from} → {$to}.";

                continue;
            }

            try {
                Schema::table($table, function (Blueprint $blueprint) use ($field): void {
                    $this->changeColumn($blueprint, $field);
                });
                $hint = $this->onlineDdlHint();
                $messages[] = "Changed column [{$table}.{$field->name}] {$from} → {$to}.".($hint !== null ? " {$hint}" : '');
            } catch (\Throwable $e) {
                $messages[] = "Skip change [{$table}.{$field->name}]: {$e->getMessage()}";
            }
        }

        return $messages;
    }

    /**
     * @return list<string>
     */
    private function syncForeignKeys(ResourceDefinition $definition, bool $dry): array
    {
        $table = $definition->table();
        $existing = $this->foreignKeyMap($table);
        $messages = [];
        $wanted = [];

        foreach ($definition->fields() as $field) {
            if ($field->type !== 'link' || $field->foreignTable() === null) {
                continue;
            }

            $wanted[$field->name] = true;

            if (isset($existing[$field->name])) {
                continue;
            }

            if ($dry) {
                $messages[] = "[dry] Would add foreign key [{$table}.{$field->name}] → {$field->foreignTable()}.id.";

                continue;
            }

            try {
                Schema::table($table, function (Blueprint $blueprint) use ($field): void {
                    $this->addForeign($blueprint, $field);
                });
                $messages[] = "Added foreign key [{$table}.{$field->name}] → {$field->foreignTable()}.id.";
            } catch (\Throwable $e) {
                $messages[] = "Skip foreign key [{$table}.{$field->name}]: {$e->getMessage()}";
            }
        }

        foreach ($existing as $column => $indexName) {
            if (isset($wanted[$column])) {
                continue;
            }

            if ($dry) {
                $messages[] = "[dry] Would drop foreign key [{$table}.{$column}] ({$indexName}).";

                continue;
            }

            try {
                Schema::table($table, function (Blueprint $blueprint) use ($indexName): void {
                    $blueprint->dropForeign($indexName);
                });
                $messages[] = "Dropped foreign key [{$table}.{$column}] ({$indexName}).";
            } catch (\Throwable $e) {
                $messages[] = "Skip drop foreign key [{$table}.{$column}]: {$e->getMessage()}";
            }
        }

        return $messages;
    }

    /**
     * @return list<string>
     */
    private function syncRenames(ResourceDefinition $definition, bool $dry): array
    {
        $table = $definition->table();
        $messages = [];

        foreach ($definition->fields() as $field) {
            if ($field->previous === null) {
                continue;
            }

            if (Schema::hasColumn($table, $field->name) || ! Schema::hasColumn($table, $field->previous)) {
                continue;
            }

            if ($dry) {
                $messages[] = "[dry] Would rename column [{$table}.{$field->previous}] → [{$field->name}].";

                continue;
            }

            try {
                Schema::table($table, function (Blueprint $blueprint) use ($field): void {
                    $blueprint->renameColumn($field->previous, $field->name);
                });
                $messages[] = "Renamed column [{$table}.{$field->previous}] → [{$field->name}].";
            } catch (\Throwable $e) {
                $messages[] = "Skip rename [{$table}.{$field->previous}]: {$e->getMessage()}";
            }
        }

        return $messages;
    }

    private function onlineDdlHint(): ?string
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql' || $driver === 'mariadb') {
            return '(MySQL: prefer ALGORITHM=INPLACE, LOCK=NONE when supported)';
        }

        return null;
    }

    /**
     * @return array<string, string>
     */
    private function foreignKeyMap(string $table): array
    {
        $columns = [];

        foreach (Schema::getForeignKeys($table) as $foreign) {
            $name = $foreign['name'] ?? null;

            foreach ($foreign['columns'] ?? [] as $column) {
                if (is_string($name) && $name !== '') {
                    $columns[$column] = $name;
                }
            }
        }

        return $columns;
    }

    /**
     * @return array<string, true>
     */
    private function foreignKeyColumns(string $table): array
    {
        $columns = [];

        foreach ($this->foreignKeyMap($table) as $column => $_) {
            $columns[$column] = true;
        }

        return $columns;
    }

    /**
     * @return list<string>
     */
    private function syncIndexes(ResourceDefinition $definition, bool $dry): array
    {
        $table = $definition->table();
        $existing = $this->indexNames($table);
        $messages = [];

        foreach ($definition->fields() as $field) {
            if (! $field->unique && ! $field->indexed) {
                continue;
            }

            $name = $field->indexName($table);

            if (isset($existing[$name]) || $this->hasIndexOnColumn($existing, $field->name, $field->unique)) {
                continue;
            }

            if ($dry) {
                $kind = $field->unique ? 'unique' : 'index';
                $messages[] = "[dry] Would add {$kind} [{$name}] on [{$table}.{$field->name}].";

                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) use ($table, $field): void {
                $this->addIndex($blueprint, $table, $field);
            });

            $kind = $field->unique ? 'unique' : 'index';
            $messages[] = "Added {$kind} [{$name}] on [{$table}.{$field->name}].";
        }

        return $messages;
    }

    /**
     * @return list<string>
     */
    private function indexMessages(ResourceDefinition $definition, bool $created): array
    {
        if (! $created) {
            return [];
        }

        $messages = [];
        $table = $definition->table();

        foreach ($definition->fields() as $field) {
            if ($field->unique) {
                $messages[] = "Added unique [{$field->indexName($table)}].";
            } elseif ($field->indexed) {
                $messages[] = "Added index [{$field->indexName($table)}].";
            }

            if ($field->type === 'link' && $field->foreignTable() !== null) {
                $messages[] = "Added foreign key [{$table}.{$field->name}] → {$field->foreignTable()}.id.";
            }
        }

        return $messages;
    }

    private function addIndex(Blueprint $blueprint, string $table, Field $field): void
    {
        if ($field->unique) {
            $blueprint->unique($field->name, $field->indexName($table));

            return;
        }

        if ($field->indexed) {
            $blueprint->index($field->name, $field->indexName($table));
        }
    }

    private function addForeign(Blueprint $blueprint, Field $field): void
    {
        if ($field->type !== 'link') {
            return;
        }

        $related = $field->foreignTable();

        if ($related === null) {
            return;
        }

        $foreign = $blueprint->foreign($field->name)
            ->references('id')
            ->on($related);

        if ($field->isRequired()) {
            $foreign->cascadeOnDelete();
        } else {
            $foreign->nullOnDelete();
        }
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function indexNames(string $table): array
    {
        $indexes = [];

        foreach (Schema::getIndexes($table) as $index) {
            $indexes[$index['name']] = $index;
        }

        return $indexes;
    }

    /**
     * @param  array<string, array<string, mixed>>  $indexes
     */
    private function hasIndexOnColumn(array $indexes, string $column, bool $unique): bool
    {
        foreach ($indexes as $index) {
            $columns = $index['columns'] ?? [];

            if ($columns === [$column] && (bool) ($index['unique'] ?? false) === $unique) {
                return true;
            }
        }

        return false;
    }

    private function fieldByName(ResourceDefinition $definition, string $name): ?Field
    {
        foreach ($definition->fields() as $field) {
            if ($field->name === $name) {
                return $field;
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    public function drop(string $resource, bool $dry = false): array
    {
        $definition = $this->registry->get($resource);
        $table = $definition->table();

        if (! Schema::hasTable($table)) {
            return ["Table [{$table}] does not exist."];
        }

        if ($dry) {
            return ["[dry] Would drop table [{$table}]."];
        }

        Schema::drop($table);

        return ["Dropped table [{$table}]."];
    }

    /**
     * @return list<string>
     */
    public function prune(?string $resource = null, bool $dry = false): array
    {
        $definitions = $resource === null
            ? $this->inspector->migrateDefinitions()
            : [$this->registry->get($resource)];

        $messages = [];

        foreach ($definitions as $definition) {
            if ($this->inspector->migrateAttribute($definition) === null) {
                continue;
            }

            $table = $definition->table();

            if (! Schema::hasTable($table)) {
                $messages[] = "Skip prune [{$table}] (missing).";

                continue;
            }

            $keep = $this->inspector->protectedColumns($definition);
            $extras = [];

            foreach (Schema::getColumnListing($table) as $column) {
                if (! in_array($column, $keep, true)) {
                    $extras[] = $column;
                }
            }

            if ($extras === []) {
                $messages[] = "No extra columns on [{$table}].";

                continue;
            }

            foreach ($extras as $column) {
                if ($dry) {
                    $messages[] = "[dry] Would drop column [{$table}.{$column}].";

                    continue;
                }

                Schema::table($table, function (Blueprint $blueprint) use ($column): void {
                    $blueprint->dropColumn($column);
                });

                $messages[] = "Dropped column [{$table}.{$column}].";
            }
        }

        return $messages === [] ? ['Nothing to prune.'] : $messages;
    }

    /**
     * @return list<string>
     */
    public function rebuild(bool $dry = false): array
    {
        $messages = [];

        foreach ($this->inspector->migrateDefinitions(reverse: true) as $definition) {
            $table = $definition->table();

            if (! Schema::hasTable($table)) {
                continue;
            }

            if ($dry) {
                $messages[] = "[dry] Would drop table [{$table}].";

                continue;
            }

            Schema::drop($table);
            $messages[] = "Dropped table [{$table}].";
        }

        return array_merge($messages, $this->sync(dry: $dry));
    }

    private function isAccount(ResourceDefinition $definition): bool
    {
        return (new ReflectionClass($definition))->getAttributes(AccountAttribute::class) !== [];
    }

    /**
     * @param  array{type: string, nullable: bool, default: mixed, field?: ?string}  $column
     */
    private function formatSpec(array $column): string
    {
        $parts = [$column['type']];

        if ($column['nullable']) {
            $parts[] = 'nullable';
        } else {
            $parts[] = 'not null';
        }

        if ($column['default'] !== null) {
            $parts[] = 'default='.json_encode($column['default']);
        }

        if (($column['field'] ?? null) !== null) {
            $parts[] = "field={$column['field']}";
        }

        return implode(' ', $parts);
    }

    private function addColumn(Blueprint $blueprint, Field $field): void
    {
        $column = $this->columnBuilder($blueprint, $field);

        if ($field->type === 'link') {
            if (! $field->isRequired()) {
                $column->nullable();
            }

            return;
        }

        if ($field->default !== null) {
            $column->default($field->default);
        } elseif (! $field->isRequired()) {
            $column->nullable();
        }
    }

    private function changeColumn(Blueprint $blueprint, Field $field): void
    {
        $column = $this->columnBuilder($blueprint, $field);

        if ($field->type === 'link') {
            if ($field->isRequired()) {
                $column->nullable(false)->change();
            } else {
                $column->nullable()->change();
            }

            return;
        }

        if ($field->default !== null) {
            $column->default($field->default)->nullable(false)->change();
        } elseif ($field->isRequired()) {
            $column->nullable(false)->change();
        } else {
            $column->nullable()->change();
        }
    }

    private function columnBuilder(Blueprint $blueprint, Field $field): mixed
    {
        return match ($field->columnType()) {
            'text' => $blueprint->text($field->name),
            'integer' => $field->type === 'link'
                ? $blueprint->unsignedBigInteger($field->name)
                : $blueprint->integer($field->name),
            'boolean' => $blueprint->boolean($field->name),
            'date' => $blueprint->date($field->name),
            default => $blueprint->string($field->name),
        };
    }
}
