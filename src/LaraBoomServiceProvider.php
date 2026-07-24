<?php

namespace LaraBoom;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use LaraBoom\Auth\GateRegistrar;
use LaraBoom\Console\DoctorCommand;
use LaraBoom\Console\ExplainCommand;
use LaraBoom\Console\InstallCommand;
use LaraBoom\Console\MakeResourceCommand;
use LaraBoom\Console\OpenApiCommand;
use LaraBoom\Console\RebuildCommand;
use LaraBoom\Console\ResourcesCommand;
use LaraBoom\Console\RoutesCommand;
use LaraBoom\Console\SchemaCommand;
use LaraBoom\Console\SeedCommand;
use LaraBoom\Console\ShellCommand;
use LaraBoom\Console\SyncDropCommand;
use LaraBoom\Console\SyncPruneCommand;
use LaraBoom\Console\SyncSchemaCommand;
use LaraBoom\Contracts\ResourceDefinition;
use LaraBoom\Definition\Boom;
use LaraBoom\Definition\Route as BoomRoute;
use LaraBoom\Discovery\BoomDiscovery;
use LaraBoom\Http\AppController;
use LaraBoom\Http\ResourceController;
use LaraBoom\Registry\EventRegistry;
use LaraBoom\Registry\JobRegistry;
use LaraBoom\Registry\MailRegistry;
use LaraBoom\Registry\NoticeRegistry;
use LaraBoom\Registry\ResourceRegistry;
use LaraBoom\Registry\RouteRegistry;
use LaraBoom\Runtime\AppHooks;
use LaraBoom\Runtime\AppRegistrar;
use LaraBoom\Runtime\ChannelRegistrar;
use LaraBoom\Runtime\EventRegistrar;
use LaraBoom\Runtime\ModelHooks;
use LaraBoom\Support\RouteTree;

class LaraBoomServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/host/sanctum.php', 'sanctum');

        $this->app->singleton(ResourceRegistry::class);
        $this->app->singleton(RouteRegistry::class);
        $this->app->singleton(EventRegistry::class);
        $this->app->singleton(JobRegistry::class);
        $this->app->singleton(MailRegistry::class);
        $this->app->singleton(NoticeRegistry::class);
        $this->app->singleton(ModelHooks::class);

        $this->app->singleton(Boom::class, function () {
            if (! class_exists(\App\App::class) || ! is_subclass_of(\App\App::class, Boom::class)) {
                return new class extends Boom {};
            }

            return new \App\App;
        });
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        $this->app->make(BoomDiscovery::class)->discover();
        $this->app->make(EventRegistrar::class)->register();
        $this->app->make(ChannelRegistrar::class)->register();
        $this->app->make(GateRegistrar::class)->register(
            $this->app->make(ResourceRegistry::class),
        );

        if ($this->app->runningInConsole()) {
            $this->app->make(AppHooks::class)->registerCommands();

            $this->commands([
                SchemaCommand::class,
                DoctorCommand::class,
                ExplainCommand::class,
                RoutesCommand::class,
                OpenApiCommand::class,
                SyncSchemaCommand::class,
                SyncDropCommand::class,
                SyncPruneCommand::class,
                RebuildCommand::class,
                MakeResourceCommand::class,
                SeedCommand::class,
                ShellCommand::class,
                ResourcesCommand::class,
                InstallCommand::class,
            ]);
        }

        $this->app['events']->listen(
            \Illuminate\Database\Events\MigrationsEnded::class,
            function (): void {
                $this->app->make(\LaraBoom\Schema\SchemaSynchronizer::class)->sync();
            },
        );

        $this->app->booted(function (): void {
            $this->app->make(AppRegistrar::class)->register(
                $this->app->make(Boom::class),
                $this->app->make(RouteRegistry::class),
            );
            $this->registerBoomRoutes();
        });
    }

    protected function registerBoomRoutes(): void
    {
        $resources = $this->app->make(ResourceRegistry::class);
        $routes = $this->app->make(RouteRegistry::class);
        $app = $this->app->make(Boom::class);
        $prefix = trim($app->apiPrefix(), '/');
        $names = array_map(
            static fn (ResourceDefinition $definition): string => $definition->name(),
            $resources->all(),
        );

        $group = Route::middleware('api')->name('boom.');

        if ($prefix !== '') {
            $group = $group->prefix($prefix);
        }

        $group->group(function () use ($resources, $routes, $app, $names): void {
            foreach ($resources->all() as $definition) {
                $this->registerResourceCustomRoutes($definition, $routes, $app);
            }

            $resource = '{resource}';
            $item = '{resource}/{id}';
            $known = $names === [] ? ['__none__'] : $names;

            Route::get($resource, [ResourceController::class, 'index'])->whereIn('resource', $known)->name('index');
            Route::post($resource, [ResourceController::class, 'store'])->whereIn('resource', $known)->name('store');

            Route::get($item, [ResourceController::class, 'show'])->whereIn('resource', $known)->name('show');
            Route::match(['put', 'patch'], $item, [ResourceController::class, 'update'])->whereIn('resource', $known)->name('update');
            Route::delete($item, [ResourceController::class, 'destroy'])->whereIn('resource', $known)->name('destroy');
        });
    }

    protected function registerResourceCustomRoutes(
        ResourceDefinition $definition,
        RouteRegistry $routes,
        Boom $app,
    ): void {
        foreach (RouteTree::flatten($definition->routes()) as $route) {
            $relative = trim($route->uri, '/');
            $uri = $definition->name().($relative !== '' ? '/'.$relative : '');
            $name = $definition->name().'.'.($route->name ?? (
                is_string($route->handler) ? $route->handler : (
                    is_array($route->handler) ? $route->handler[1] : 'route'
                )
            ));

            $built = new BoomRoute(
                $route->methods,
                $uri,
                $route->handler,
                $route->middleware,
                $name,
            );

            $index = $routes->push($definition, $built);
            $middleware = $app->resolveMiddleware(
                $built->middleware === [] ? null : $built->middleware,
            );

            $action = Route::match($built->methods, $built->uri, AppController::class)
                ->defaults('boomRoute', $index)
                ->name($built->name);

            if ($middleware !== []) {
                $action->middleware($middleware);
            }
        }
    }
}
