<?php

namespace LaraBoom\Support;

use Illuminate\Support\Str;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use SplFileInfo;

final class ClassScanner
{
    /**
     * @template T of object
     * @param  class-string<T>  $type
     * @return list<class-string<T>>
     */
    public static function in(string $directory, string $namespace, string $type): array
    {
        if (! is_dir($directory)) {
            return [];
        }

        $classes = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, RecursiveDirectoryIterator::SKIP_DOTS),
        );

        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.php')) {
                continue;
            }

            $relative = Str::after($file->getPathname(), $directory.DIRECTORY_SEPARATOR);
            $relative = str_replace('\\', '/', $relative);
            $class = $namespace.'\\'.str_replace('/', '\\', Str::beforeLast($relative, '.php'));

            if (! class_exists($class) || ! is_subclass_of($class, $type)) {
                continue;
            }

            $reflection = new ReflectionClass($class);

            if ($reflection->isAbstract()) {
                continue;
            }

            $classes[] = $class;
        }

        sort($classes);

        return $classes;
    }
}
