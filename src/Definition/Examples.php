<?php

namespace LaraBoom\Definition;

use InvalidArgumentException;
use LaraBoom\Contracts\ResourceDefinition;
use LaraBoom\Runtime\SeedFactory;

final class Examples
{
    /**
     * @param  list<array<int|string, mixed>>  $rows
     */
    public function __construct(
        public readonly array $rows,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function resolve(ResourceDefinition $definition): array
    {
        $names = array_map(
            static fn ($field): string => $field->name,
            $definition->fields(),
        );
        $defaults = $definition->defaults();
        $resolved = [];

        foreach ($this->rows as $index => $row) {
            if (! is_array($row)) {
                throw new InvalidArgumentException("Seed row [{$index}] must be an array.");
            }

            if ($row !== []) {
                $mapped = [];

                foreach ($row as $key => $value) {
                    if (is_int($key)) {
                        if (! isset($names[$key])) {
                            throw new InvalidArgumentException(
                                "Seed row [{$index}] has more values than fields on [{$definition->name()}].",
                            );
                        }

                        $mapped[$names[$key]] = $value;
                    } else {
                        $mapped[$key] = $value;
                    }
                }

                $row = $mapped;
            }

            $resolved[] = SeedFactory::complete(
                $definition,
                array_merge($defaults, $row),
                $index + 1,
            );
        }

        return $resolved;
    }
}
