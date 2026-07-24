<?php

namespace LaraBoom\Console;

use Illuminate\Foundation\Application;
use Symfony\Component\Console\Formatter\OutputFormatterStyle;
use Symfony\Component\Console\Input\ArgvInput;
use Symfony\Component\Console\Output\ConsoleOutput;
use Symfony\Component\Console\Output\OutputInterface;

final class BoomKernel
{
    /**
     * @var array<string, string>
     */
    private const ALIASES = [
        'key' => 'key:generate',
        'discover' => 'package:discover',
        'tinker' => 'shell',
    ];

    public function __construct(
        private readonly Application $app,
    ) {}

    /**
     * @param  list<string>  $argv
     */
    public function handle(array $argv): int
    {
        $command = $argv[1] ?? null;

        if ($command === null || $command === 'help' || $command === '--help' || $command === '-h') {
            $this->help();

            return 0;
        }

        if ($command === 'list' && ! isset($argv[2])) {
            $this->help();

            return 0;
        }

        return $this->app->handleCommand(new ArgvInput($this->translate($argv)));
    }

    /**
     * @param  list<string>  $argv
     * @return list<string>
     */
    private function translate(array $argv): array
    {
        $command = $argv[1] ?? null;

        if ($command !== null && isset(self::ALIASES[$command])) {
            $argv[1] = self::ALIASES[$command];
        }

        return $argv;
    }

    private function help(): void
    {
        $out = new ConsoleOutput(OutputInterface::VERBOSITY_NORMAL, true);
        $formatter = $out->getFormatter();
        $formatter->setStyle('title', new OutputFormatterStyle('cyan', null, ['bold']));
        $formatter->setStyle('section', new OutputFormatterStyle('yellow', null, ['bold']));
        $formatter->setStyle('cmd', new OutputFormatterStyle('green', null, ['bold']));
        $formatter->setStyle('arg', new OutputFormatterStyle('magenta'));
        $formatter->setStyle('opt', new OutputFormatterStyle('blue'));
        $formatter->setStyle('muted', new OutputFormatterStyle('gray'));

        $out->writeln('');
        $out->writeln('  <title>LaraBoom</title>  <muted>console</muted>');
        $out->writeln('  <muted>'.str_repeat('-', 56).'</muted>');
        $out->writeln('');

        $this->section($out, 'Resources', [
            ['php boom make {name} [fields...] [--sync] [--force]', 'Create app/Resources/{Name}.php'],
            ['php boom resources', 'List resources with migrate/seed/routes flags'],
        ]);

        $this->section($out, 'Schema', [
            ['php boom schema', 'Status of #[Migrate] tables (cols / drift / rows / seeds)'],
            ['php boom schema {resource}', 'Column-level expected vs actual SQL'],
            ['php boom schema --check [--json]', 'CI: fail on missing/drift'],
            ['php boom sync [resource] [--dry]', 'Create missing tables/columns/indexes from resources'],
            ['php boom sync:drop {resource} --force', 'Revert: drop resource table'],
            ['php boom sync:prune [resource] --force', 'Drop DB columns not on the resource'],
            ['php boom rebuild --force [--seed]', 'Drop all #[Migrate] tables and recreate'],
            ['php boom doctor', 'Health: key, db, schema drift, queue, seeds'],
            ['php boom openapi [--out=] [--json]', 'OpenAPI 3 from resources + paths + #[Check]'],
        ]);

        $this->section($out, 'Seed', [
            ['php boom seed [--fresh] [resource]', 'Seed resources with seeds() or #[Seed]'],
            ['php boom seed --status', 'Seed coverage: defined vs rows in DB'],
        ]);

        $this->section($out, 'Database', [
            ['php boom migrate [--force] [--fresh] [--seed]', 'Run package migrations (auto sync after)'],
            ['php boom install [--fresh]', 'key + migrate + sync + seed'],
        ]);

        $this->section($out, 'App', [
            ['php boom shell', 'Interactive LaraBoom shell (alias: tinker)'],
            ['php boom tinker [--execute=]', 'Same as shell'],
            ['php boom key', 'Generate APP_KEY'],
            ['php boom routes [--json]', 'List LaraBoom HTTP routes'],
            ['php boom explain {resource}', 'Fields, allow, filters, relations, routes'],
            ['php boom discover', 'Discover packages (Composer hook)'],
            ['php boom queue:work', 'Process queued jobs'],
            ['php boom schedule:run', 'Run due scheduled tasks'],
        ]);

        $this->section($out, 'Make', [
            ['php boom make {Name} [fields...] [--sync]', 'Resource (default)'],
            ['php boom make {Name} --type=resource|route|service|job|event', 'Author stubs (colocated under Resources/)'],
            ['#[Job] #[On] #[Mail] #[Allow] #[Scope] #[Filter] #[Check] on entities', 'Laravel ops as attributes'],
        ]);

        $appCommands = $this->appCommands();

        if ($appCommands !== []) {
            $this->section($out, 'Commands', $appCommands);
        }

        $this->section($out, 'Examples', [
            ['php boom schema products', 'Inspect products columns'],
            ['php boom sync --dry', 'Preview schema changes'],
            ['php boom rebuild --force --seed', 'Full DB rebuild + seed'],
            ['php boom sync:drop orders --force', 'Drop orders table only'],
            ['php boom seed --status', 'See which seeds are applied'],
            ['php boom install --fresh', 'Full local bootstrap'],
        ]);

        $out->writeln('  <muted>Help:</muted>  <cmd>php boom</cmd>  <muted>|</muted>  <cmd>php boom help</cmd>');
        $out->writeln('');
    }

    /**
     * @return list<array{0: string, 1: string}>
     */
    private function appCommands(): array
    {
        if (! $this->app->bound(\LaraBoom\Definition\Boom::class)) {
            return [];
        }

        return $this->app->make(\LaraBoom\Runtime\AppHooks::class)->commandRows();
    }

    /**
     * @param  list<array{0: string, 1: string}>  $rows
     */
    private function section(OutputInterface $out, string $title, array $rows): void
    {
        $out->writeln("  <section>{$title}</section>");
        $out->writeln('');

        foreach ($rows as [$command, $description]) {
            $styled = $this->colorizeCommand($command);
            $out->writeln("    {$styled}");
            $out->writeln("      <muted>{$description}</muted>");
            $out->writeln('');
        }
    }

    private function colorizeCommand(string $command): string
    {
        $command = preg_replace_callback(
            '/\{([a-zA-Z0-9_.-]+)\}/',
            static fn (array $match): string => "\0ARG{$match[1]}\0",
            $command,
        ) ?? $command;

        $command = preg_replace_callback(
            '/\[([^\]]+)\]/',
            static fn (array $match): string => "\0OPT{$match[1]}\0",
            $command,
        ) ?? $command;

        $command = preg_replace(
            '/\bphp boom\b/',
            '<cmd>php boom</cmd>',
            $command,
        ) ?? $command;

        $command = preg_replace(
            '/\0OPT([^\0]+)\0/',
            '<opt>[$1]</opt>',
            $command,
        ) ?? $command;

        $command = preg_replace(
            '/\0ARG([^\0]+)\0/',
            '<arg>{$1}</arg>',
            $command,
        ) ?? $command;

        return $command;
    }
}
