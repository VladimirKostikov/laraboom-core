<?php

namespace LaraBoom\Runtime;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Artisan;
use LaraBoom\Attributes\Every;
use LaraBoom\Attributes\Run;
use LaraBoom\Definition\Boom;
use LaraBoom\Registry\ResourceRegistry;
use ReflectionMethod;

final class AppHooks
{
    public function __construct(
        private readonly Boom $app,
        private readonly ResourceRegistry $resources,
    ) {}

    public function registerCommands(): void
    {
        foreach ($this->hooked(Run::class) as [$owner, $method, $run]) {
            /** @var Run $run */
            Artisan::command($run->signature, function () use ($owner, $method) {
                $parameters = [];

                foreach ($method->getParameters() as $parameter) {
                    $name = $parameter->getName();
                    $parameters[] = $this->hasOption($name)
                        ? $this->option($name)
                        : $this->argument($name);
                }

                $result = $method->invoke($owner, ...$parameters);

                if (is_string($result) && $result !== '') {
                    $this->line($result);
                }

                return is_int($result) ? $result : self::SUCCESS;
            })->purpose($run->about !== '' ? $run->about : $method->getName());
        }
    }

    public function registerSchedule(Schedule $schedule): void
    {
        foreach ($this->hooked(Every::class) as [$owner, $method, $every]) {
            /** @var Every $every */
            $event = $schedule->call(fn () => $method->invoke($owner));
            $freq = strtolower($every->freq);

            match (true) {
                $freq === 'hourly' => $event->hourly(),
                $freq === 'daily' && $every->at !== null => $event->dailyAt($every->at),
                $freq === 'daily' => $event->daily(),
                $freq === 'weekly' => $event->weekly(),
                default => $event->cron($every->freq),
            };
        }
    }

    /**
     * @return list<array{0: string, 1: string}>
     */
    public function commandRows(): array
    {
        $rows = [];

        foreach ($this->hooked(Run::class) as [$owner, $method, $run]) {
            /** @var Run $run */
            $rows[] = [
                'php boom '.$run->signature,
                $run->about !== '' ? $run->about : $method->getName(),
            ];
        }

        return $rows;
    }

    /**
     * @param  class-string  $attribute
     * @return list<array{0: object, 1: ReflectionMethod, 2: object}>
     */
    private function hooked(string $attribute): array
    {
        $items = [];

        foreach ($this->subjects() as $owner) {
            $reflection = new \ReflectionClass($owner);

            foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                if ($method->getDeclaringClass()->getName() !== $reflection->getName()) {
                    continue;
                }

                $attrs = $method->getAttributes($attribute);

                if ($attrs === []) {
                    continue;
                }

                $items[] = [$owner, $method, $attrs[0]->newInstance()];
            }
        }

        return $items;
    }

    /**
     * @return list<object>
     */
    private function subjects(): array
    {
        return [$this->app, ...array_values($this->resources->all())];
    }
}
