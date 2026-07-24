<?php

namespace LaraBoom\Console;

use Illuminate\Console\Command;
use LaraBoom\Attributes\Account as AccountAttribute;
use LaraBoom\Attributes\Migrate;
use LaraBoom\Attributes\Seed;
use LaraBoom\Registry\ResourceRegistry;
use ReflectionClass;

final class ResourcesCommand extends Command
{
    protected $signature = 'resources';

    protected $description = 'List LaraBoom resources';

    public function handle(ResourceRegistry $registry): int
    {
        $rows = [];

        foreach ($registry->all() as $definition) {
            $reflection = new ReflectionClass($definition);
            $flags = [];

            if ($reflection->getAttributes(Migrate::class) !== []) {
                $flags[] = 'migrate';
            }

            if ($reflection->getAttributes(Seed::class) !== [] || $definition->seeds() !== []) {
                $flags[] = 'seed';
            }

            if ($reflection->getAttributes(AccountAttribute::class) !== []) {
                $flags[] = 'account';
            }

            if ($definition->routes() !== []) {
                $flags[] = 'routes';
            }

            $rows[] = [
                $definition->name(),
                $definition::class,
                implode(', ', $flags) ?: '—',
            ];
        }

        if ($rows === []) {
            $this->warn('No resources found.');

            return self::SUCCESS;
        }

        $this->table(['name', 'class', 'flags'], $rows);

        return self::SUCCESS;
    }
}
