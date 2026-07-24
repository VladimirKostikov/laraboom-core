<?php

namespace LaraBoom\Console;

use Illuminate\Console\Command;
use LaraBoom\Schema\SchemaSynchronizer;

final class RebuildCommand extends Command
{
    protected $signature = 'rebuild
        {--seed : Seed after rebuild}
        {--fresh : Alias of --seed (wipe + seed)}
        {--force : Required to drop tables}
        {--dry : Plan drop + sync without applying}';

    protected $description = 'Drop all #[Migrate] tables and recreate from resources';

    public function handle(SchemaSynchronizer $synchronizer): int
    {
        if (! $this->option('force') && ! $this->option('dry')) {
            $this->error('Refusing to rebuild without --force (or pass --dry).');

            return self::FAILURE;
        }

        foreach ($synchronizer->rebuild((bool) $this->option('dry')) as $message) {
            $this->line($message);
        }

        if ($this->option('dry')) {
            $this->info('Dry rebuild complete.');

            return self::SUCCESS;
        }

        if ($this->option('seed') || $this->option('fresh')) {
            $this->call('seed', ['--fresh' => true]);
        }

        $this->info('Database rebuild complete.');

        return self::SUCCESS;
    }
}
