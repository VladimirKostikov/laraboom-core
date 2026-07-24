<?php

namespace LaraBoom\Console;

use Illuminate\Console\Command;
use LaraBoom\Schema\SchemaSynchronizer;

final class SyncSchemaCommand extends Command
{
    protected $signature = 'sync
        {resource? : Sync a single resource}
        {--dry : Show planned changes without applying}';

    protected $description = 'Sync database tables from #[Migrate] resources';

    public function handle(SchemaSynchronizer $synchronizer): int
    {
        $messages = $synchronizer->sync(
            $this->argument('resource'),
            (bool) $this->option('dry'),
        );

        foreach ($messages as $message) {
            $this->line($message);
        }

        $this->info($this->option('dry') ? 'Dry sync complete.' : 'LaraBoom schema sync complete.');

        return self::SUCCESS;
    }
}
