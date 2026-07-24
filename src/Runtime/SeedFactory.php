<?php

namespace LaraBoom\Runtime;

use LaraBoom\Contracts\ResourceDefinition;
use LaraBoom\Definition\Field;

final class SeedFactory
{
    /**
     * @return list<array<string, mixed>>
     */
    public static function make(ResourceDefinition $definition, int $count): array
    {
        $rows = [];

        for ($index = 1; $index <= $count; $index++) {
            $rows[] = self::complete($definition, [], $index);
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    public static function complete(ResourceDefinition $definition, array $row, int $index): array
    {
        foreach ($definition->fields() as $field) {
            if (! $field->fillable || array_key_exists($field->name, $row)) {
                continue;
            }

            $row[$field->name] = self::value($field, $index);
        }

        return $row;
    }

    private static function value(Field $field, int $index): mixed
    {
        if (
            ! self::required($field)
            && $field->default === null
            && ! in_array($field->type, ['boolean', 'enum', 'link'], true)
        ) {
            return null;
        }

        if ($field->default !== null && $field->type !== 'enum') {
            if (is_int($field->default)) {
                return $field->default + ($index - 1);
            }

            if (is_bool($field->default)) {
                return $index % 2 === 1 ? $field->default : ! $field->default;
            }

            return $field->default;
        }

        if (self::isEmail($field)) {
            return "user{$index}@example.com";
        }

        return match ($field->type) {
            'enum' => self::enumValue($field, $index),
            'boolean' => $index % 2 === 1,
            'integer', 'money' => self::integerValue($field, $index),
            'link' => self::linkValue($field, $index),
            'date' => now()->addDays($index - 1)->toDateString(),
            'text' => "Sample {$field->label()} for demo row {$index}.",
            default => ucfirst(str_replace('_', ' ', $field->name))." {$index}",
        };
    }

    private static function linkValue(Field $field, int $index): mixed
    {
        $related = $field->relatedDefinition();

        if ($related === null) {
            return null;
        }

        $ids = $related->query()->orderBy('id')->pluck('id')->all();

        if ($ids === []) {
            return null;
        }

        return $ids[($index - 1) % count($ids)];
    }

    private static function required(Field $field): bool
    {
        return in_array('required', $field->rules, true);
    }

    private static function isEmail(Field $field): bool
    {
        if (str_contains($field->name, 'email')) {
            return true;
        }

        foreach ($field->rules as $rule) {
            if ($rule === 'email' || str_starts_with((string) $rule, 'email:')) {
                return true;
            }
        }

        return false;
    }

    private static function enumValue(Field $field, int $index): mixed
    {
        if ($field->options === []) {
            return $field->default;
        }

        return $field->options[($index - 1) % count($field->options)];
    }

    private static function integerValue(Field $field, int $index): int
    {
        $min = 1;
        $max = null;

        foreach ($field->rules as $rule) {
            if (is_string($rule) && str_starts_with($rule, 'min:')) {
                $min = (int) substr($rule, 4);
            }

            if (is_string($rule) && str_starts_with($rule, 'max:')) {
                $max = (int) substr($rule, 4);
            }
        }

        if ($field->default !== null) {
            $value = (int) $field->default + ($index - 1);
        } else {
            $value = $min + ($index - 1) * 10;
        }

        if ($max !== null) {
            $value = min($value, $max);
        }

        return max($value, $min);
    }
}
