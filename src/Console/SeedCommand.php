<?php

namespace LaraBoom\Console;

use Illuminate\Console\Command;
use LaraBoom\Contracts\ResourceDefinition;
use LaraBoom\Registry\ResourceRegistry;
use LaraBoom\Schema\SchemaInspector;

final class SeedCommand extends Command
{
    protected $signature = 'seed
        {resource? : Optional resource name}
        {--fresh : Truncate resource tables before seed}
        {--status : Show seed coverage without writing}';

    protected $description = 'Seed resources with seeds() or #[Seed]';

    public function handle(ResourceRegistry $registry, SchemaInspector $inspector): int
    {
        if ($this->option('status')) {
            return $this->status($registry, $inspector);
        }

        $resource = $this->argument('resource');
        $definitions = $resource
            ? [$registry->get($resource)]
            : $inspector->orderByLinks(array_values($registry->all()));

        if ($this->option('fresh') && $resource === null) {
            foreach (array_reverse($definitions) as $definition) {
                $this->wipe($definition);
            }
        }

        foreach ($definitions as $definition) {
            $rows = $definition->resolvedSeeds();

            if ($rows === []) {
                $this->line("Skip [{$definition->name()}] (no seeds).");

                continue;
            }

            if ($this->option('fresh') && $resource !== null) {
                $this->wipe($definition);
            }

            foreach ($rows as $row) {
                $definition->query()->create($row);
            }

            $this->info("Seeded [{$definition->name()}] with ".count($rows).' row(s).');
        }

        return self::SUCCESS;
    }

    private function status(ResourceRegistry $registry, SchemaInspector $inspector): int
    {
        $rows = [];

        foreach ($inspector->orderByLinks(array_values($registry->all())) as $definition) {
            $defined = count($definition->resolvedSeeds());
            $count = 0;
            $exists = \Illuminate\Support\Facades\Schema::hasTable($definition->table());

            if ($exists) {
                try {
                    $count = (int) $definition->query()->count();
                } catch (\Throwable) {
                    $count = 0;
                }
            }

            $state = match (true) {
                $defined === 0 && $count === 0 => 'empty',
                $defined === 0 && $count > 0 => 'live-only',
                ! $exists => 'no-table',
                $count === 0 => 'pending',
                $count < $defined => 'partial',
                $count === $defined => 'seeded',
                default => 'extra-rows',
            };

            $rows[] = [
                $definition->name(),
                $definition->table(),
                (string) $defined,
                $exists ? (string) $count : '—',
                $state,
            ];
        }

        $this->table(['resource', 'table', 'defined', 'rows', 'status'], $rows);

        return self::SUCCESS;
    }

    private function wipe(ResourceDefinition $definition): void
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable($definition->table())) {
            return;
        }

        $definition->query()->delete();
    }
}
