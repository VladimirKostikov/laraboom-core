<?php

namespace LaraBoom\Console;

use Illuminate\Console\Command;
use LaraBoom\Schema\SchemaSynchronizer;

final class SyncPruneCommand extends Command
{
    protected $signature = 'sync:prune
        {resource? : Limit to one resource}
        {--force : Required to drop extra columns}
        {--dry : Show extra columns without dropping}';

    protected $description = 'Drop DB columns that are not declared on #[Migrate] resources';

    public function handle(SchemaSynchronizer $synchronizer): int
    {
        if (! $this->option('force') && ! $this->option('dry')) {
            $this->error('Refusing to prune without --force (or pass --dry).');

            return self::FAILURE;
        }

        foreach ($synchronizer->prune($this->argument('resource'), (bool) $this->option('dry')) as $message) {
            $this->line($message);
        }

        return self::SUCCESS;
    }
}
