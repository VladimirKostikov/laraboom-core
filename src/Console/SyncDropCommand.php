<?php

namespace LaraBoom\Console;

use Illuminate\Console\Command;
use LaraBoom\Schema\SchemaSynchronizer;

final class SyncDropCommand extends Command
{
    protected $signature = 'sync:drop
        {resource : Resource table to drop}
        {--force : Required to actually drop}
        {--dry : Show what would be dropped}';

    protected $description = 'Revert a #[Migrate] resource by dropping its table';

    public function handle(SchemaSynchronizer $synchronizer): int
    {
        if (! $this->option('force') && ! $this->option('dry')) {
            $this->error('Refusing to drop without --force (or pass --dry).');

            return self::FAILURE;
        }

        foreach ($synchronizer->drop($this->argument('resource'), (bool) $this->option('dry')) as $message) {
            $this->line($message);
        }

        return self::SUCCESS;
    }
}
