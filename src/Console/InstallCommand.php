<?php

namespace LaraBoom\Console;

use Illuminate\Console\Command;

final class InstallCommand extends Command
{
    protected $signature = 'install {--fresh : Wipe and reseed after migrate}';

    protected $description = 'Bootstrap LaraBoom: key, migrate, sync, seed';

    public function handle(): int
    {
        if (blank(config('app.key'))) {
            $this->call('key:generate');
        } else {
            $this->line('APP_KEY already set.');
        }

        $this->call('migrate', ['--force' => true]);
        $this->call('sync');
        $this->call('seed', ['--fresh' => $this->option('fresh')]);
        $this->linkPublicStorage();

        $this->info('LaraBoom install complete.');

        return self::SUCCESS;
    }

    private function linkPublicStorage(): void
    {
        $link = public_path('storage');
        $target = '../storage/public';

        if (is_link($link) || file_exists($link)) {
            if (! $this->laravel->make('files')->delete($link)) {
                $this->error("Could not replace existing storage link [{$link}].");

                return;
            }
        }

        if (! symlink($target, $link)) {
            $this->error("Could not link [{$link}] → [{$target}].");

            return;
        }

        $this->info("The [{$link}] link has been connected to [{$target}].");
    }
}
