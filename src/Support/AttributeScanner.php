<?php

namespace LaraBoom\Support;

use Illuminate\Support\Str;
use LaraBoom\Attributes\Fire;
use LaraBoom\Attributes\Job;
use LaraBoom\Attributes\Mail;
use LaraBoom\Attributes\Notice;
use LaraBoom\Attributes\On;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use ReflectionMethod;
use SplFileInfo;

final class AttributeScanner
{
    /**
     * @param  class-string  $attribute
     * @return list<class-string>
     */
    public static function classes(string $directory, string $namespace, string $attribute): array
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

            if (! class_exists($class)) {
                continue;
            }

            $reflection = new ReflectionClass($class);

            if ($reflection->isAbstract() || $reflection->getAttributes($attribute) === []) {
                continue;
            }

            $classes[] = $class;
        }

        sort($classes);

        return $classes;
    }

    /**
     * @return list<array{0: class-string|string, 1: class-string|array{0: class-string, 1: string}}>
     */
    public static function listeners(string $directory, string $namespace): array
    {
        if (! is_dir($directory)) {
            return [];
        }

        $pairs = [];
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

            if (! class_exists($class)) {
                continue;
            }

            $reflection = new ReflectionClass($class);

            if ($reflection->isAbstract()) {
                continue;
            }

            foreach ($reflection->getAttributes(On::class) as $attribute) {
                $pairs[] = [$attribute->newInstance()->event, $class];
            }

            foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                if ($method->getDeclaringClass()->getName() !== $class) {
                    continue;
                }

                foreach ($method->getAttributes(On::class) as $attribute) {
                    $pairs[] = [$attribute->newInstance()->event, [$class, $method->getName()]];
                }
            }
        }

        return $pairs;
    }

    /**
     * @param  class-string  $attribute
     * @return list<array{0: object, 1: array{0: class-string, 1: string}}>
     */
    public static function methods(string $directory, string $namespace, string $attribute): array
    {
        if (! is_dir($directory)) {
            return [];
        }

        $pairs = [];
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

            if (! class_exists($class)) {
                continue;
            }

            $reflection = new ReflectionClass($class);

            if ($reflection->isAbstract()) {
                continue;
            }

            foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                if ($method->getDeclaringClass()->getName() !== $class) {
                    continue;
                }

                foreach ($method->getAttributes($attribute) as $instance) {
                    $pairs[] = [$instance->newInstance(), [$class, $method->getName()]];
                }
            }
        }

        return $pairs;
    }
}
