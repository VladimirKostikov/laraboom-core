<?php

namespace LaraBoom\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use LaraBoom\Registry\ResourceRegistry;
use LaraBoom\Schema\SchemaInspector;

final class DoctorCommand extends Command
{
    protected $signature = 'doctor';

    protected $description = 'Health check: key, database, schema drift, queue, seeds';

    public function handle(ResourceRegistry $registry, SchemaInspector $inspector): int
    {
        $ok = true;

        $this->newLine();
        $this->info('LaraBoom doctor');
        $this->newLine();

        $key = (string) config('app.key');
        $ok = $this->check('APP_KEY', $key !== '', $key === '' ? 'missing — php boom key' : 'set') && $ok;

        try {
            DB::connection()->getPdo();
            $ok = $this->check('database', true, config('database.default').' connected') && $ok;
        } catch (\Throwable $e) {
            $ok = $this->check('database', false, $e->getMessage()) && $ok;
        }

        $queue = (string) config('queue.default');
        $ok = $this->check('queue', $queue !== '', "driver={$queue}") && $ok;

        if ($queue === 'database') {
            $jobs = Schema::hasTable('jobs');
            $ok = $this->check('jobs table', $jobs, $jobs ? 'ready' : 'missing — php boom migrate') && $ok;
        }

        $reports = $inspector->all();
        $drift = array_values(array_filter(
            $reports,
            static fn (array $report): bool => in_array($report['status'], ['missing', 'drift'], true),
        ));
        $ok = $this->check(
            'schema',
            $drift === [],
            $drift === []
                ? count($reports).' #[Migrate] table(s) synced'
                : count($drift).' drift — php boom schema',
        ) && $ok;

        foreach ($drift as $report) {
            $this->line("    <fg=yellow>· {$report['resource']}: {$report['status']}</>");
        }

        $seedGaps = 0;

        foreach ($registry->all() as $definition) {
            $defined = count($definition->resolvedSeeds());

            if ($defined === 0 || ! Schema::hasTable($definition->table())) {
                continue;
            }

            $rows = (int) $definition->query()->count();

            if ($rows === 0) {
                $seedGaps++;
                $this->line("    <fg=yellow>· {$definition->name()}: {$defined} seeds defined, 0 rows</>");
            }
        }

        $ok = $this->check(
            'seeds',
            $seedGaps === 0,
            $seedGaps === 0 ? 'ok' : "{$seedGaps} empty — php boom seed",
        ) && $ok;

        $publicRoot = (string) (config('filesystems.disks.public.root') ?? '');
        $publicOk = $publicRoot !== '' && is_dir($publicRoot) && is_writable($publicRoot);
        $this->check('storage public', $publicOk, $publicOk ? $publicRoot : 'missing/unwritable', soft: true);

        $link = public_path('storage');
        $linked = is_link($link) || is_dir($link);
        $this->check('storage link', $linked, $linked ? $link : 'missing — php boom install / storage:link', soft: true);

        $boomLog = config('logging.channels.boom') !== null;
        $this->check('boom log', $boomLog, $boomLog ? 'channel=boom' : 'channel missing', soft: true);

        $this->newLine();
        $this->line($ok ? '<fg=green>All good.</>' : '<fg=red>Fix the items above.</>');
        $this->newLine();

        return $ok ? self::SUCCESS : self::FAILURE;
    }

    private function check(string $label, bool $pass, string $detail, bool $soft = false): bool
    {
        $mark = $pass ? '<fg=green>ok</>' : ($soft ? '<fg=yellow>warn</>' : '<fg=red>fail</>');
        $this->line("  [{$mark}] <info>{$label}</info>  {$detail}");

        return $soft ? true : $pass;
    }
}
