<?php

namespace LaraBoom\Support;

use LaraBoom\Definition\Field;

final class LinkChoices
{
    /**
     * @return array<int|string, string>
     */
    public static function for(Field $field): array
    {
        if ($field->type !== 'link' || $field->related === null) {
            return [];
        }

        $related = $field->relatedDefinition();

        if ($related === null) {
            return [];
        }

        $display = $field->displayField();
        $choices = [];

        foreach ($related->query()->orderBy($related->newModel()->getKeyName())->get() as $row) {
            $choices[$row->getKey()] = (string) ($row->{$display} ?? $row->getKey());
        }

        return $choices;
    }

    public static function label(Field $field, mixed $id): string
    {
        if ($id === null || $id === '') {
            return '—';
        }

        $choices = self::for($field);

        return $choices[$id] ?? (string) $id;
    }
}
