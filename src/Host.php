<?php

namespace LaraBoom;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\RegisterProviders;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use LaraBoom\Definition\Boom;
use LaraBoom\Http\Middleware\PreferJson;
use LaraBoom\Runtime\AppHooks;
use Symfony\Component\HttpFoundation\Response;

final class Host
{
    public static function boot(string $basePath): Application
    {
        $basePath = rtrim($basePath, DIRECTORY_SEPARATOR);
        $systemPath = $basePath.'/system';
        $providers = $systemPath.'/providers.php';
        $channelsPath = $basePath.'/app/Channels.php';

        foreach ([
            $systemPath.'/cache',
            $systemPath.'/runtime/framework/cache/data',
            $systemPath.'/runtime/framework/sessions',
            $systemPath.'/runtime/framework/views',
            $systemPath.'/runtime/framework/testing',
            $systemPath.'/runtime/logs',
            $basePath.'/storage/private',
            $basePath.'/storage/public',
        ] as $directory) {
            if (! is_dir($directory)) {
                mkdir($directory, 0777, true);
            }
        }

        if (! is_file($providers)) {
            file_put_contents($providers, "<?php\n\nreturn [];\n");
        }

        $builder = Application::configure(basePath: $basePath)
            ->withEvents(discover: false)
            ->withRouting(health: '/up')
            ->withMiddleware(function (Middleware $middleware): void {
                $middleware->alias([
                    'idempotent' => \LaraBoom\Http\Middleware\Idempotent::class,
                ]);

                $middleware->append(\LaraBoom\Http\Middleware\RequestId::class);

                $middleware->api(prepend: [
                    PreferJson::class,
                ]);

                $apiPatterns = self::apiRequestPatterns();

                $middleware->redirectGuestsTo(function (Request $request) use ($apiPatterns): ?string {
                    if ($request->is('api/*', ...$apiPatterns) || $request->expectsJson()) {
                        return null;
                    }

                    return '/login';
                });

                $middleware->redirectUsersTo('/account');
            })
            ->withExceptions(function (Exceptions $exceptions): void {
                $apiPatterns = self::apiRequestPatterns();

                $exceptions->shouldRenderJsonWhen(
                    static fn (Request $request): bool => $request->is('api/*', ...$apiPatterns) || $request->expectsJson(),
                );

                $exceptions->render(function (AuthenticationException $exception, Request $request) use ($apiPatterns): ?Response {
                    if (! $request->is('api/*', ...$apiPatterns) && ! $request->expectsJson()) {
                        return null;
                    }

                    return response()->json([
                        'message' => $exception->getMessage() ?: 'Unauthenticated.',
                    ], 401);
                });

                $exceptions->render(function (AuthorizationException $exception, Request $request) use ($apiPatterns): ?Response {
                    if (! $request->is('api/*', ...$apiPatterns) && ! $request->expectsJson()) {
                        return null;
                    }

                    return response()->json([
                        'message' => $exception->getMessage() ?: 'This action is unauthorized.',
                    ], 403);
                });

                if (class_exists(\App\App::class) && is_subclass_of(\App\App::class, Boom::class)) {
                    (new \App\App)->exceptions($exceptions);
                }
            })
            ->withSchedule(function (Schedule $schedule): void {
                if (! app()->bound(AppHooks::class)) {
                    return;
                }

                app(AppHooks::class)->registerSchedule($schedule);
            });

        $builder->withBroadcasting($channelsPath);

        $app = $builder->create();

        $app->usePublicPath($basePath.'/web');
        $app->useStoragePath($systemPath.'/runtime');
        $app->useConfigPath(__DIR__.'/../config/host');
        $app->useBootstrapPath($systemPath);
        $app->useDatabasePath($systemPath.'/runtime');

        RegisterProviders::merge([], $providers);

        return $app;
    }

    /**
     * @return list<string>
     */
    private static function apiRequestPatterns(): array
    {
        if (! class_exists(\App\App::class) || ! is_subclass_of(\App\App::class, Boom::class)) {
            return [];
        }

        return (new \App\App)->apiPatterns();
    }
}
