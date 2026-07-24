<?php

namespace LaraBoom\Definition;

use InvalidArgumentException;
use LaraBoom\Contracts\ResourceDefinition;

final class Field
{
    /**
     * @param  class-string<ResourceDefinition>|null  $related
     */
    private function __construct(
        public readonly string $name,
        public readonly string $type,
        public readonly array $rules = [],
        public readonly mixed $default = null,
        public readonly bool $fillable = true,
        public readonly array $options = [],
        public readonly ?string $related = null,
        public readonly ?string $display = null,
        public readonly bool $unique = false,
        public readonly bool $indexed = false,
        public readonly bool $filterable = false,
        public readonly bool $sortable = false,
        public readonly ?string $previous = null,
        public readonly ?string $currency = null,
    ) {}

    public static function string(string $name): self
    {
        return new self($name, 'string');
    }

    public static function text(string $name): self
    {
        return new self($name, 'text');
    }

    public static function integer(string $name): self
    {
        return new self($name, 'integer');
    }

    public static function boolean(string $name): self
    {
        return new self($name, 'boolean');
    }

    public static function date(string $name): self
    {
        return new self($name, 'date', ['required', 'date']);
    }

    public static function secret(string $name): self
    {
        return new self($name, 'secret', ['required', 'string', 'min:8']);
    }

    public static function file(string $name): self
    {
        return new self($name, 'file', ['nullable', 'file']);
    }

    public static function money(string $name, string $currency = 'RUB'): self
    {
        return new self(
            $name,
            'money',
            ['required', 'integer', 'min:0'],
            null,
            true,
            [],
            null,
            null,
            false,
            false,
            false,
            false,
            null,
            $currency,
        );
    }

    /**
     * @param  list<string|int>  $options
     */
    public static function enum(string $name, array $options): self
    {
        return new self(
            $name,
            'enum',
            ['required', 'in:'.implode(',', $options)],
            null,
            true,
            $options,
        );
    }

    /**
     * @param  class-string<ResourceDefinition>  $related
     */
    public static function link(string $name, string $related, ?string $display = null): self
    {
        if (! is_subclass_of($related, ResourceDefinition::class)) {
            throw new InvalidArgumentException("Link [{$name}] must point to a resource definition.");
        }

        $relatedDefinition = new $related;
        $table = $relatedDefinition->table();

        return new self(
            $name,
            'link',
            ['integer', 'exists:'.$table.',id'],
            null,
            true,
            [],
            $related,
            $display,
        );
    }

    public function rules(string|array $rules): self
    {
        $normalized = is_string($rules) ? explode('|', $rules) : $rules;

        return $this->clone(rules: $normalized);
    }

    public function default(mixed $value): self
    {
        return $this->clone(default: $value, defaultSet: true);
    }

    public function readonly(): self
    {
        return $this->clone(fillable: false);
    }

    public function unique(bool $unique = true): self
    {
        return $this->clone(unique: $unique, indexed: $unique ? false : $this->indexed);
    }

    public function index(bool $indexed = true): self
    {
        return $this->clone(indexed: $indexed && ! $this->unique);
    }

    public function filter(bool $filterable = true): self
    {
        return $this->clone(filterable: $filterable);
    }

    public function sort(bool $sortable = true): self
    {
        return $this->clone(sortable: $sortable);
    }

    public function was(string $previous): self
    {
        return $this->clone(previous: $previous, previousSet: true);
    }

    public function label(): string
    {
        $name = str_ends_with($this->name, '_id')
            ? substr($this->name, 0, -3)
            : $this->name;

        return str_replace('_', ' ', ucfirst($name));
    }

    public function cast(): ?string
    {
        return match ($this->type) {
            'integer', 'link', 'money' => 'integer',
            'boolean' => 'boolean',
            'date' => 'date:Y-m-d',
            'secret' => 'hashed',
            default => null,
        };
    }

    public function columnType(): string
    {
        return match ($this->type) {
            'text' => 'text',
            'integer', 'link', 'money' => 'integer',
            'boolean' => 'boolean',
            'date' => 'date',
            'enum', 'string', 'secret', 'file' => 'string',
            default => 'string',
        };
    }

    public function isRequired(): bool
    {
        return in_array('required', $this->rules, true);
    }

    public function foreignTable(): ?string
    {
        return $this->relatedDefinition()?->table();
    }

    public function indexName(string $table): string
    {
        $suffix = $this->unique ? 'unique' : 'index';

        return "{$table}_{$this->name}_{$suffix}";
    }

    public function relatedDefinition(): ?ResourceDefinition
    {
        if ($this->related === null) {
            return null;
        }

        return new $this->related;
    }

    public function displayField(): string
    {
        if ($this->display !== null) {
            return $this->display;
        }

        $related = $this->relatedDefinition();

        if ($related === null) {
            return 'id';
        }

        foreach (['name', 'title', 'subject', 'email', 'slug'] as $candidate) {
            foreach ($related->fields() as $field) {
                if ($field->name === $candidate) {
                    return $candidate;
                }
            }
        }

        foreach ($related->fields() as $field) {
            if (in_array($field->type, ['string', 'text', 'enum'], true)) {
                return $field->name;
            }
        }

        return 'id';
    }

    /**
     * @return array<string, mixed>
     */
    public function validationRules(string $operation): array
    {
        $rules = $this->rules;

        if ($this->type === 'enum' && $this->options !== [] && $rules === []) {
            $rules = ['required', 'in:'.implode(',', $this->options)];
        }

        if ($this->unique && ! $this->hasRule($rules, 'unique:')) {
            $rules[] = 'unique:{table},'.$this->name;
        }

        if ($operation === 'update') {
            $rules = array_values(array_filter(
                $rules,
                static fn (string $rule): bool => $rule !== 'required',
            ));

            if ($rules !== [] || $this->rules !== []) {
                array_unshift($rules, 'sometimes');
            }
        }

        return [$this->name => $rules];
    }

    /**
     * @param  list<string>  $rules
     */
    private function hasRule(array $rules, string $prefix): bool
    {
        foreach ($rules as $rule) {
            if (is_string($rule) && str_starts_with($rule, $prefix)) {
                return true;
            }
        }

        return false;
    }

    private function clone(
        ?array $rules = null,
        mixed $default = null,
        bool $defaultSet = false,
        ?bool $fillable = null,
        ?bool $unique = null,
        ?bool $indexed = null,
        ?bool $filterable = null,
        ?bool $sortable = null,
        ?string $previous = null,
        bool $previousSet = false,
        ?string $currency = null,
        bool $currencySet = false,
    ): self {
        return new self(
            $this->name,
            $this->type,
            $rules ?? $this->rules,
            $defaultSet ? $default : $this->default,
            $fillable ?? $this->fillable,
            $this->options,
            $this->related,
            $this->display,
            $unique ?? $this->unique,
            $indexed ?? $this->indexed,
            $filterable ?? $this->filterable,
            $sortable ?? $this->sortable,
            $previousSet ? $previous : $this->previous,
            $currencySet ? $currency : $this->currency,
        );
    }
}
