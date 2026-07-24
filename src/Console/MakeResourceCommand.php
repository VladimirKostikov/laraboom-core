<?php

namespace LaraBoom\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

final class MakeResourceCommand extends Command
{
    protected $signature = 'make
        {name : Class or path (Product, or Resources/Product/WriteAudit)}
        {fields?* : Resource fields like title:string (resource type only)}
        {--type=resource : resource|route|service|job|event|mail|notice}
        {--sync : Run sync after creating a resource}
        {--force : Overwrite existing file}';

    protected $description = 'Create a LaraBoom author class';

    public function handle(): int
    {
        $type = strtolower((string) $this->option('type'));

        return match ($type) {
            'resource' => $this->makeResource(),
            'service' => $this->writeBeside(fn (string $ns, string $class): string => $this->serviceStub($ns, $class), 'service'),
            'job' => $this->writeBeside(fn (string $ns, string $class): string => $this->jobStub($ns, $class), 'job'),
            'event' => $this->writeBeside(fn (string $ns, string $class): string => $this->eventStub($ns, $class), 'event'),
            'mail' => $this->writeBeside(fn (string $ns, string $class): string => $this->mailStub($ns, $class), 'mail'),
            'notice' => $this->writeBeside(fn (string $ns, string $class): string => $this->noticeStub($ns, $class), 'notice'),
            'route' => $this->write('Routes', $this->routeStub($this->className()), 'route'),
            'command', 'schedule', 'pipe', 'middleware', 'policy', 'channel' => $this->rejectLaravelClone($type),
            default => $this->failType($type),
        };
    }

    private function rejectLaravelClone(string $type): int
    {
        $hint = match ($type) {
            'command' => 'Add #[Run(\'...\')] on App or a Resource method',
            'schedule' => 'Add #[Every(\'daily\')] on App or a Resource method',
            'pipe', 'middleware' => 'Add a Closure alias in App::through()',
            'policy' => 'Add #[Allow(\'delete\', \'auth|owner|method\')] on the Resource',
            'channel' => 'Add #[Channel(\'name.{id}\')] and #[Broadcast(\'name.{id}\')] on the Resource',
            default => 'Use Boom attributes instead',
        };

        $this->error("Type [{$type}] is not a separate class. {$hint}");

        return self::FAILURE;
    }

    private function serviceStub(string $namespace, string $class): string
    {
        return <<<PHP
<?php

namespace {$namespace};

final class {$class}
{
}
PHP;
    }

    private function className(): string
    {
        return Str::studly(basename(str_replace('\\', '/', $this->argument('name'))));
    }

    private function failType(string $type): int
    {
        $this->error("Unknown type [{$type}].");

        return self::FAILURE;
    }

    private function makeResource(): int
    {
        $class = $this->className();
        $directory = app_path('Resources');
        $path = $directory.'/'.$class.'.php';

        if (File::exists($path) && ! $this->option('force')) {
            $this->error("Resource [{$class}] already exists.");

            return self::FAILURE;
        }

        File::ensureDirectoryExists($directory);
        File::put($path, $this->resourceStub($class, $this->argument('fields') ?? []));
        require_once $path;

        $this->info("Created app/Resources/{$class}.php");
        $this->laravel->make(\LaraBoom\Discovery\BoomDiscovery::class)->discover();

        if ($this->option('sync')) {
            $this->call('sync');
        }

        return self::SUCCESS;
    }

    /**
     * @param  callable(string, string): string  $stub
     */
    private function writeBeside(callable $stub, string $label): int
    {
        $parts = array_values(array_filter(array_map(
            static fn (string $part): string => Str::studly($part),
            explode('/', str_replace('\\', '/', trim($this->argument('name'), '/\\'))),
        )));

        if (count($parts) < 2) {
            $this->error("Use a path next to domain code, e.g. Resources/Product/{$this->className()}");

            return self::FAILURE;
        }

        if (! in_array($parts[0], ['Resources', 'Routes'], true)) {
            array_unshift($parts, 'Resources');
        }

        $class = array_pop($parts);
        $relative = implode('/', $parts);
        $namespace = 'App\\'.str_replace('/', '\\', $relative);
        $directory = app_path($relative);
        $path = $directory.'/'.$class.'.php';

        if (File::exists($path) && ! $this->option('force')) {
            $this->error(ucfirst($label)." [{$class}] already exists.");

            return self::FAILURE;
        }

        File::ensureDirectoryExists($directory);
        File::put($path, $stub($namespace, $class));
        $this->info("Created app/{$relative}/{$class}.php");

        return self::SUCCESS;
    }

    private function write(string $folder, string $contents, string $label): int
    {
        $class = $this->className();
        $directory = app_path($folder);
        $path = $directory.'/'.$class.'.php';

        if (File::exists($path) && ! $this->option('force')) {
            $this->error(ucfirst($label)." [{$class}] already exists.");

            return self::FAILURE;
        }

        File::ensureDirectoryExists($directory);
        File::put($path, $contents);
        $this->info("Created app/{$folder}/{$class}.php");

        return self::SUCCESS;
    }

    /**
     * @param  list<string>  $fields
     */
    private function resourceStub(string $class, array $fields): string
    {
        $fieldLines = [];

        foreach ($fields as $field) {
            $fieldLines[] = '            '.$this->fieldLine($field).',';
        }

        if ($fieldLines === []) {
            $fieldLines[] = "            Text('name', needed: true, max: 255),";
        }

        $fieldsBlock = implode("\n", $fieldLines);
        $uses = $this->usesForFields($fields);
        $sampleHint = $this->sampleHint($fields);

        return <<<PHP
<?php

namespace App\\Resources;

use LaraBoom\\Attributes\\Migrate;
use LaraBoom\\Definition\\Examples;
use LaraBoom\\Definition\\Resource;
{$uses}use function LaraBoom\\Author\\Examples;
use function LaraBoom\\Author\\Sample;

#[Migrate]
final class {$class} extends Resource
{
    public function fields(): array
    {
        return [
{$fieldsBlock}
        ];
    }

    public function seeds(): Examples
    {
        return Examples(
            Sample({$sampleHint}),
            Sample({$sampleHint}),
        );
    }
}
PHP;
    }

    private function jobStub(string $namespace, string $class): string
    {
        return <<<PHP
<?php

namespace {$namespace};

use LaraBoom\\Attributes\\Job;

#[Job]
final class {$class}
{
    public function __invoke(): void
    {
        //
    }
}
PHP;
    }

    private function eventStub(string $namespace, string $class): string
    {
        return <<<PHP
<?php

namespace {$namespace};

use LaraBoom\\Attributes\\Fire;

#[Fire]
final class {$class}
{
}
PHP;
    }

    private function mailStub(string $namespace, string $class): string
    {
        return <<<PHP
<?php

namespace {$namespace};

use LaraBoom\\Attributes\\Mail;

#[Mail('{$class}')]
final class {$class}
{
    public function body(): string
    {
        return '<p>{$class}</p>';
    }
}
PHP;
    }

    private function noticeStub(string $namespace, string $class): string
    {
        return <<<PHP
<?php

namespace {$namespace};

use LaraBoom\\Attributes\\Notice;

#[Notice(via: ['database'])]
final class {$class}
{
    public function data(object \$notifiable): array
    {
        return ['message' => '{$class}'];
    }
}
PHP;
    }

    private function routeStub(string $class): string
    {
        $uri = '/'.Str::kebab($class);

        return <<<PHP
<?php

namespace App\\Routes;

use Illuminate\\Http\\Request;
use LaraBoom\\Attributes\\Get;
use LaraBoom\\Definition\\Path;

final class {$class} extends Path
{
    #[Get('{$uri}', name: '{$uri}')]
    public function handle(Request \$request): mixed
    {
        return ['ok' => true];
    }
}
PHP;
    }

    /**
     * @param  list<string>  $fields
     */
    private function usesForFields(array $fields): string
    {
        $needed = ['Text'];

        foreach ($fields as $field) {
            [, $type] = array_pad(explode(':', $field, 2), 2, 'string');
            $type = strtolower($type);

            $needed[] = match (true) {
                str_starts_with($type, 'enum:') => 'OneOf',
                $type === 'text' => 'Story',
                in_array($type, ['integer', 'int'], true) => 'Number',
                $type === 'money' => 'Money',
                in_array($type, ['boolean', 'bool'], true) => 'YesNo',
                $type === 'date' => 'OnDay',
                $type === 'email' => 'Email',
                in_array($type, ['file', 'upload'], true) => 'Upload',
                default => 'Text',
            };
        }

        $lines = [];

        foreach (array_unique($needed) as $fn) {
            $lines[] = "use function LaraBoom\\Author\\{$fn};";
        }

        return $lines === [] ? '' : implode("\n", $lines)."\n";
    }

    private function fieldLine(string $definition): string
    {
        [$name, $type] = array_pad(explode(':', $definition, 2), 2, 'string');
        $name = Str::snake($name);
        $type = strtolower($type);

        if (str_starts_with($type, 'enum:')) {
            $options = explode(',', substr($type, 5));
            $quoted = implode(', ', array_map(
                static fn (string $option): string => "'".trim($option)."'",
                $options,
            ));

            return "OneOf('{$name}', [{$quoted}])";
        }

        return match ($type) {
            'text' => "Story('{$name}', needed: true)",
            'integer', 'int' => "Number('{$name}', needed: true)",
            'money' => "Money('{$name}', needed: true)",
            'boolean', 'bool' => "YesNo('{$name}')",
            'date' => "OnDay('{$name}')",
            'email' => "Email('{$name}')",
            'file', 'upload' => "Upload('{$name}')",
            default => "Text('{$name}', needed: true, max: 255)",
        };
    }

    /**
     * @param  list<string>  $fields
     */
    private function sampleHint(array $fields): string
    {
        if ($fields === []) {
            return "'Example'";
        }

        [$name] = array_pad(explode(':', $fields[0], 2), 2, 'string');

        return "'".Str::title(str_replace('_', ' ', Str::snake($name)))."'";
    }
}
