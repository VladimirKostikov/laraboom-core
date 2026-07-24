<?php

namespace LaraBoom\Console;

use Illuminate\Console\Command;
use LaraBoom\Schema\SchemaInspector;

final class SchemaCommand extends Command
{
    protected $signature = 'schema
        {resource? : Resource name for column-level detail}
        {--json : Dump machine-readable report}
        {--check : Exit 1 when any table is missing or drifted}';

    protected $description = 'Show #[Migrate] schema status: tables, columns, seeds, drift';

    public function handle(SchemaInspector $inspector): int
    {
        $resource = $this->argument('resource');

        if ($resource !== null) {
            $code = $this->detail($inspector->for($resource));

            return $this->option('check') ? $this->exitFor([$inspector->for($resource)]) : $code;
        }

        $reports = $inspector->all();

        if ($this->option('json')) {
            $this->line(json_encode($reports, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            return $this->option('check') ? $this->exitFor($reports) : self::SUCCESS;
        }

        if ($reports === []) {
            $this->warn('No resources marked with #[Migrate].');

            return self::SUCCESS;
        }

        $rows = [];

        foreach ($reports as $report) {
            $missing = count(array_filter($report['columns'], fn ($c) => $c['status'] === 'missing'));
            $extra = count(array_filter($report['columns'], fn ($c) => $c['status'] === 'extra'));
            $mismatch = count(array_filter($report['columns'], fn ($c) => $c['status'] === 'mismatch'));

            $rows[] = [
                $report['resource'],
                $report['table'],
                $report['status'],
                $report['exists'] ? 'yes' : 'no',
                (string) count($report['columns']),
                $missing || $extra || $mismatch
                    ? "miss:{$missing} extra:{$extra} drift:{$mismatch}"
                    : '—',
                (string) $report['rows'],
                (string) $report['seeds'],
                $this->flags($report),
            ];
        }

        $this->table(
            ['resource', 'table', 'status', 'exists', 'cols', 'diff', 'rows', 'seeds', 'flags'],
            $rows,
        );

        $this->newLine();
        $this->line('  Detail: <info>php boom schema {resource}</info>');
        $this->line('  Sync:   <info>php boom sync</info>  · dry: <info>php boom sync --dry</info>');
        $this->line('  Revert: <info>php boom sync:drop {resource} --force</info>');
        $this->line('  Prune:  <info>php boom sync:prune [--force]</info>');
        $this->line('  Reset:  <info>php boom rebuild --force [--seed]</info>');
        $this->line('  CI:     <info>php boom schema --check</info> · <info>php boom doctor</info>');

        return $this->option('check') ? $this->exitFor($reports) : self::SUCCESS;
    }

    /**
     * @param  list<array<string, mixed>>  $reports
     */
    private function exitFor(array $reports): int
    {
        foreach ($reports as $report) {
            if (in_array($report['status'], ['missing', 'drift'], true)) {
                $this->error("Schema drift on [{$report['resource']}] ({$report['status']}).");

                return self::FAILURE;
            }
        }

        return self::SUCCESS;
    }

    /**
     * @param  array<string, mixed>  $report
     */
    private function detail(array $report): int
    {
        if ($this->option('json')) {
            $this->line(json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            return self::SUCCESS;
        }

        $this->newLine();
        $this->info("{$report['resource']} → {$report['table']}");
        $this->line("  class:         {$report['class']}");
        $this->line('  status:        '.$this->colorStatus($report['status']));
        $this->line('  exists:        '.($report['exists'] ? 'yes' : 'no'));
        $this->line('  timestamps:    '.($report['timestamps'] ? 'yes' : 'no'));
        $this->line('  soft deletes:  '.($report['soft_deletes'] ? 'yes' : 'no'));
        $this->line("  rows:          {$report['rows']}");
        $this->line("  seed rows:     {$report['seeds']}");
        $this->newLine();

        $rows = [];

        foreach ($report['columns'] as $column) {
            $rows[] = [
                $column['name'],
                $column['field'] ?? '—',
                $this->formatSide($column['expected']),
                $this->formatSide($column['actual']),
                $column['status'],
            ];
        }

        $this->table(['column', 'field', 'expected', 'actual', 'status'], $rows);

        return self::SUCCESS;
    }

    /**
     * @param  array{type: string, nullable: bool, default: mixed}|null  $side
     */
    private function formatSide(?array $side): string
    {
        if ($side === null) {
            return '—';
        }

        $parts = [$side['type']];
        $parts[] = $side['nullable'] ? 'null' : 'not null';

        if ($side['default'] !== null) {
            $parts[] = 'default='.json_encode($side['default']);
        }

        return implode(', ', $parts);
    }

    /**
     * @param  array<string, mixed>  $report
     */
    private function flags(array $report): string
    {
        $flags = [];

        if ($report['timestamps']) {
            $flags[] = 'ts';
        }

        if ($report['soft_deletes']) {
            $flags[] = 'soft';
        }

        return $flags === [] ? '—' : implode(',', $flags);
    }

    private function colorStatus(string $status): string
    {
        return match ($status) {
            'synced' => "<fg=green>{$status}</>",
            'missing', 'drift' => "<fg=red>{$status}</>",
            'extra' => "<fg=yellow>{$status}</>",
            default => $status,
        };
    }
}
