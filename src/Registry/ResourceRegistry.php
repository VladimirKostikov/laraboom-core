<?php

namespace LaraBoom\Registry;

use InvalidArgumentException;
use LaraBoom\Contracts\ResourceDefinition;

final class ResourceRegistry
{
    /**
     * @var array<string, ResourceDefinition>
     */
    private array $resources = [];

    public function register(ResourceDefinition $definition): void
    {
        $this->resources[$definition->name()] = $definition;
    }

    public function get(string $name): ResourceDefinition
    {
        if (! isset($this->resources[$name])) {
            throw new InvalidArgumentException("Unknown resource [{$name}].");
        }

        return $this->resources[$name];
    }

    public function has(string $name): bool
    {
        return isset($this->resources[$name]);
    }

    /**
     * @return array<string, ResourceDefinition>
     */
    public function all(): array
    {
        return $this->resources;
    }
}
