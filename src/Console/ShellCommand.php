<?php

namespace LaraBoom\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Env;
use Illuminate\Support\Str;
use LaraBoom\Definition\Field;
use LaraBoom\Definition\Relation;
use LaraBoom\Definition\Resource;
use LaraBoom\Model\ResourceModel;
use LaraBoom\Registry\ResourceRegistry;
use LaraBoom\Tinker\BoomCaster;
use Laravel\Tinker\ClassAliasAutoloader;
use Psy\Configuration;
use Psy\Shell;
use Psy\VersionUpdater\Checker;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputOption;
use Throwable;

final class ShellCommand extends Command
{
    protected $name = 'shell';

    protected $description = 'LaraBoom interactive shell (tinker)';

    /**
     * @var list<string>
     */
    private array $whitelist = [
        'clear-compiled',
        'down',
        'env',
        'inspire',
        'migrate',
        'migrate:install',
        'optimize',
        'up',
        'schema',
        'sync',
        'sync:drop',
        'sync:prune',
        'rebuild',
        'seed',
        'resources',
        'routes',
    ];

    public function handle(): int
    {
        if (! class_exists(Shell::class)) {
            $this->error('laravel/tinker (psy/psysh) is required. Run: composer require laravel/tinker');

            return self::FAILURE;
        }

        $this->getApplication()->setCatchExceptions(false);

        $config = Configuration::fromInput($this->input);
        $config->setUpdateCheck(Checker::NEVER);
        $config->setStartupMessage($this->banner());

        $appConfig = $this->laravel->make('config');
        $config->setTrustProject($appConfig->get('tinker.trust_project', 'always'));

        $config->getPresenter()->addCasters($this->casters());

        require_once dirname(__DIR__).'/Tinker/bootstrap.php';

        if ($this->option('execute')) {
            $config->setRawOutput(true);
        }

        $shell = new Shell($config);
        $shell->addCommands($this->shellCommands());
        $shell->setIncludes(array_values(array_filter([
            ...$this->argument('include'),
            dirname(__DIR__).'/Tinker/bootstrap.php',
        ])));
        $shell->setScopeVariables($this->scopeVariables());

        $path = $this->classMapPath();

        $loader = is_file($path)
            ? ClassAliasAutoloader::register(
                $shell,
                $path,
                $this->aliases($appConfig->get('tinker.alias', [])),
                $appConfig->get('tinker.dont_alias', []),
            )
            : null;

        if ($code = $this->option('execute')) {
            try {
                $shell->setOutput($this->output);
                $shell->execute($code, true);
            } catch (Throwable $e) {
                $shell->writeException($e);

                return self::FAILURE;
            } finally {
                $loader?->unregister();
            }

            return self::SUCCESS;
        }

        try {
            return $shell->run();
        } finally {
            $loader?->unregister();
        }
    }

    private function classMapPath(): string
    {
        $candidates = [
            Env::get('COMPOSER_VENDOR_DIR', $this->laravel->basePath().DIRECTORY_SEPARATOR.'vendor')
                .'/composer/autoload_classmap.php',
            dirname(__DIR__, 2).'/vendor/composer/autoload_classmap.php',
        ];

        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return $candidates[0];
    }

    /**
     * @return array<string, mixed>
     */
    private function scopeVariables(): array
    {
        $registry = $this->laravel->make(ResourceRegistry::class);
        $scope = [
            'registry' => $registry,
            'boom' => $this->laravel->make(\LaraBoom\Definition\Boom::class),
        ];

        foreach ($registry->all() as $name => $definition) {
            $var = Str::camel(Str::singular($name));
            $scope[$var] = $definition;
            $scope[$name] = $definition;
        }

        return $scope;
    }

    /**
     * @param  list<string>  $configured
     * @return list<string>
     */
    private function aliases(array $configured): array
    {
        $aliases = $configured;

        foreach ($this->laravel->make(ResourceRegistry::class)->all() as $definition) {
            $aliases[] = $definition::class;
        }

        return array_values(array_unique($aliases));
    }

    /**
     * @return array<string, callable|string>
     */
    private function casters(): array
    {
        $casters = [
            Resource::class => [BoomCaster::class, 'castResource'],
            ResourceModel::class => [BoomCaster::class, 'castResourceModel'],
            Field::class => [BoomCaster::class, 'castField'],
            Relation::class => [BoomCaster::class, 'castRelation'],
            'Illuminate\Support\Collection' => 'Laravel\Tinker\TinkerCaster::castCollection',
            'Illuminate\Support\HtmlString' => 'Laravel\Tinker\TinkerCaster::castHtmlString',
            'Illuminate\Support\Stringable' => 'Laravel\Tinker\TinkerCaster::castStringable',
            'Illuminate\Database\Eloquent\Model' => 'Laravel\Tinker\TinkerCaster::castModel',
            'Illuminate\Foundation\Application' => 'Laravel\Tinker\TinkerCaster::castApplication',
        ];

        return array_merge($casters, (array) $this->laravel->make('config')->get('tinker.casters', []));
    }

    /**
     * @return list<\Symfony\Component\Console\Command\Command>
     */
    private function shellCommands(): array
    {
        $commands = [];

        foreach ($this->getApplication()->all() as $name => $command) {
            if (in_array($name, $this->whitelist, true)) {
                $commands[] = $command;
            }
        }

        foreach ((array) $this->laravel->make('config')->get('tinker.commands', []) as $command) {
            $commands[] = $this->getApplication()->add($this->laravel->make($command));
        }

        return $commands;
    }

    private function banner(): string
    {
        $names = array_keys($this->laravel->make(ResourceRegistry::class)->all());
        $list = $names === [] ? '(none)' : implode(', ', $names);

        return <<<TXT

  <fg=cyan;options=bold>LaraBoom</> shell
  resources: <comment>{$list}</comment>

  <info>res('products')</info>  ·  <info>\$product</info> / <info>\$products</info>
  <info>schema()</info> · <info>schema('orders')</info>
  author: <info>fire</info> <info>go</info> <info>send</info> <info>notify</info> <info>note</info> <info>remember</info>
  boom cmds: <info>schema</info> <info>sync</info> <info>seed</info> <info>resources</info>

TXT;
    }

    protected function getArguments(): array
    {
        return [
            ['include', InputArgument::IS_ARRAY, 'Include file(s) before starting the shell'],
        ];
    }

    protected function getOptions(): array
    {
        return [
            ['execute', null, InputOption::VALUE_OPTIONAL, 'Execute the given code using the shell'],
        ];
    }
}
