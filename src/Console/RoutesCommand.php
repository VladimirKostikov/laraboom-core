<?php

namespace LaraBoom\Console;

use Illuminate\Console\Command;
use LaraBoom\Definition\Boom;
use LaraBoom\Definition\Path;
use LaraBoom\Registry\ResourceRegistry;
use LaraBoom\Registry\RouteRegistry;
use LaraBoom\Support\RouteTree;

final class RoutesCommand extends Command
{
    protected $signature = 'routes {--json : Dump as JSON}';

    protected $description = 'List LaraBoom HTTP routes (CRUD + Path + custom)';

    public function handle(ResourceRegistry $resources, RouteRegistry $routes, Boom $app): int
    {
        $rows = [];

        foreach ($resources->all() as $definition) {
            $name = $definition->name();

            foreach (['index' => 'GET', 'store' => 'POST'] as $op => $method) {
                if ($definition->allows($op)) {
                    $rows[] = [$method, $app->apiUri($name), $name.'.'.$op, 'crud'];
                }
            }

            foreach (['show' => 'GET', 'update' => 'PUT|PATCH', 'destroy' => 'DELETE'] as $op => $method) {
                if ($definition->allows($op)) {
                    $rows[] = [$method, $app->apiUri($name.'/{id}'), $name.'.'.$op, 'crud'];
                }
            }

            foreach (RouteTree::flatten($definition->routes()) as $route) {
                $relative = trim($route->uri, '/');
                $uri = $app->apiUri($name.($relative !== '' ? '/'.$relative : ''));
                $rows[] = [
                    implode('|', $route->methods),
                    $uri,
                    $route->name ?? $name.'.'.(is_string($route->handler) ? $route->handler : 'custom'),
                    'resource',
                ];
            }
        }

        foreach ($routes->all() as [$owner, $route]) {
            if (! $owner instanceof Path) {
                continue;
            }

            $rows[] = [
                implode('|', $route->methods),
                $route->uri === '/' ? '/' : '/'.trim($route->uri, '/'),
                $route->name ?? class_basename($owner).'.'.(is_string($route->handler) ? $route->handler : 'handle'),
                'path',
            ];
        }

        usort($rows, static fn (array $a, array $b): int => [$a[1], $a[0]] <=> [$b[1], $b[0]]);

        if ($this->option('json')) {
            $this->line(json_encode(array_map(
                static fn (array $row): array => [
                    'methods' => $row[0],
                    'uri' => $row[1],
                    'name' => $row[2],
                    'kind' => $row[3],
                ],
                $rows,
            ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            return self::SUCCESS;
        }

        $this->newLine();
        $this->table(['Methods', 'URI', 'Name', 'Kind'], $rows);
        $this->line('  '.count($rows).' route(s)');
        $this->newLine();

        return self::SUCCESS;
    }
}
