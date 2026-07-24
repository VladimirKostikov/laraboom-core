<?php

namespace LaraBoom\OpenApi;

use LaraBoom\Attributes\Check;
use LaraBoom\Contracts\ResourceDefinition;
use LaraBoom\Definition\Boom;
use LaraBoom\Definition\Field;
use LaraBoom\Definition\Path;
use LaraBoom\Definition\Route;
use LaraBoom\Registry\ResourceRegistry;
use LaraBoom\Registry\RouteRegistry;
use LaraBoom\Support\RouteTree;
use ReflectionMethod;

final class OpenApiExporter
{
    public function __construct(
        private readonly ResourceRegistry $resources,
        private readonly RouteRegistry $routes,
        private readonly Boom $app,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function document(string $title = 'LaraBoom', string $version = '0.1.0'): array
    {
        $paths = [];
        $schemas = [];

        foreach ($this->resources->all() as $definition) {
            $schemaName = $this->schemaName($definition);
            $schemas[$schemaName] = $this->resourceSchema($definition);
            $schemas[$schemaName.'Input'] = $this->resourceInputSchema($definition);

            foreach ($this->crudPaths($definition, $schemaName) as $path => $ops) {
                $paths[$path] = array_merge($paths[$path] ?? [], $ops);
            }

            foreach (RouteTree::flatten($definition->routes()) as $route) {
                $this->mergePath($paths, $this->resourceCustomPath($definition, $route));
            }
        }

        foreach ($this->routes->all() as [$owner, $route]) {
            if (! $owner instanceof Path) {
                continue;
            }

            $this->mergePath($paths, $this->sitePath($owner, $route));
        }

        ksort($paths);

        return [
            'openapi' => '3.0.3',
            'info' => [
                'title' => $title,
                'version' => $version,
            ],
            'paths' => $paths,
            'components' => [
                'schemas' => $schemas,
                'securitySchemes' => [
                    'sanctum' => [
                        'type' => 'http',
                        'scheme' => 'bearer',
                        'bearerFormat' => 'Sanctum',
                    ],
                ],
            ],
        ];
    }

    public function yaml(string $title = 'LaraBoom', string $version = '0.1.0'): string
    {
        return $this->toYaml($this->document($title, $version));
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function crudPaths(ResourceDefinition $definition, string $schema): array
    {
        $base = $this->app->apiUri($definition->name());
        $item = $base.'/{id}';
        $paths = [];

        if ($definition->allows('index')) {
            $paths[$base]['get'] = $this->withSecurity([
                'operationId' => $definition->name().'.index',
                'tags' => [$definition->name()],
                'summary' => 'List '.$definition->name(),
                'parameters' => $this->listParameters($definition),
                'responses' => [
                    '200' => [
                        'description' => 'OK',
                        'content' => [
                            'application/json' => [
                                'schema' => [
                                    'type' => 'object',
                                    'properties' => [
                                        'data' => [
                                            'type' => 'array',
                                            'items' => ['$ref' => '#/components/schemas/'.$schema],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ], $definition, 'index', 'viewAny');
        }

        if ($definition->allows('store')) {
            $paths[$base]['post'] = $this->withSecurity([
                'operationId' => $definition->name().'.store',
                'tags' => [$definition->name()],
                'summary' => 'Create '.$definition->name(),
                'requestBody' => $this->jsonBody($schema.'Input'),
                'responses' => [
                    '201' => [
                        'description' => 'Created',
                        'content' => [
                            'application/json' => [
                                'schema' => ['$ref' => '#/components/schemas/'.$schema],
                            ],
                        ],
                    ],
                ],
            ], $definition, 'store', 'create');
        }

        if ($definition->allows('show')) {
            $paths[$item]['get'] = $this->withSecurity([
                'operationId' => $definition->name().'.show',
                'tags' => [$definition->name()],
                'summary' => 'Show '.$definition->name(),
                'parameters' => [$this->idParam()],
                'responses' => [
                    '200' => [
                        'description' => 'OK',
                        'content' => [
                            'application/json' => [
                                'schema' => ['$ref' => '#/components/schemas/'.$schema],
                            ],
                        ],
                    ],
                ],
            ], $definition, 'show', 'view');
        }

        if ($definition->allows('update')) {
            $paths[$item]['put'] = $this->withSecurity([
                'operationId' => $definition->name().'.update',
                'tags' => [$definition->name()],
                'summary' => 'Update '.$definition->name(),
                'parameters' => [$this->idParam()],
                'requestBody' => $this->jsonBody($schema.'Input'),
                'responses' => [
                    '200' => [
                        'description' => 'OK',
                        'content' => [
                            'application/json' => [
                                'schema' => ['$ref' => '#/components/schemas/'.$schema],
                            ],
                        ],
                    ],
                ],
            ], $definition, 'update', 'update');
        }

        if ($definition->allows('destroy')) {
            $paths[$item]['delete'] = $this->withSecurity([
                'operationId' => $definition->name().'.destroy',
                'tags' => [$definition->name()],
                'summary' => 'Delete '.$definition->name(),
                'parameters' => [$this->idParam()],
                'responses' => [
                    '204' => ['description' => 'Deleted'],
                ],
            ], $definition, 'destroy', 'delete');
        }

        return $paths;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function resourceCustomPath(ResourceDefinition $definition, Route $route): array
    {
        $relative = trim($route->uri, '/');
        $uri = $this->app->apiUri($definition->name().($relative !== '' ? '/'.$relative : ''));
        $uri = $this->openapiPath($uri);
        $ops = [];

        foreach ($route->methods as $method) {
            $ops[strtolower($method)] = $this->operation(
                $definition->name().'.'.(is_string($route->handler) ? $route->handler : ($route->name ?? 'custom')),
                [$definition->name()],
                $route,
                $definition,
            );
        }

        return [$uri => $ops];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function sitePath(Path $path, Route $route): array
    {
        $uri = $this->openapiPath($route->uri === '/' ? '/' : '/'.trim($route->uri, '/'));
        $tag = class_basename($path::class);
        $ops = [];

        foreach ($route->methods as $method) {
            $ops[strtolower($method)] = $this->operation(
                ($route->name ?? $tag.'.'.(is_string($route->handler) ? $route->handler : 'handle')),
                [$tag],
                $route,
                $path,
            );
        }

        return [$uri => $ops];
    }

    private function operation(string $operationId, array $tags, Route $route, object $owner): array
    {
        $op = [
            'operationId' => $operationId,
            'tags' => $tags,
            'summary' => $route->name ?? $operationId,
            'responses' => [
                '200' => ['description' => 'OK'],
            ],
        ];

        if ($route->middleware !== []) {
            $op['x-boom-only'] = $route->middleware;
        }

        if ($this->routeNeedsAuth($owner, $route)) {
            $op['security'] = [['sanctum' => []]];
        }

        $check = $this->checkRules($owner, $route);

        if ($check !== null) {
            $op['requestBody'] = [
                'required' => true,
                'content' => [
                    'application/json' => [
                        'schema' => $this->rulesToSchema($check),
                    ],
                    'application/x-www-form-urlencoded' => [
                        'schema' => $this->rulesToSchema($check),
                    ],
                ],
            ];
        }

        foreach ($this->pathParams($route->uri) as $param) {
            $op['parameters'][] = $param;
        }

        return $op;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function checkRules(object $owner, Route $route): ?array
    {
        if (! is_string($route->handler) || ! method_exists($owner, $route->handler)) {
            return null;
        }

        $attrs = (new ReflectionMethod($owner, $route->handler))->getAttributes(Check::class);

        if ($attrs === []) {
            return null;
        }

        return $attrs[0]->newInstance()->rules;
    }

    /**
     * @param  array<string, mixed>  $rules
     * @return array<string, mixed>
     */
    private function rulesToSchema(array $rules): array
    {
        $properties = [];
        $required = [];

        foreach ($rules as $name => $fieldRules) {
            $list = is_array($fieldRules) ? $fieldRules : explode('|', (string) $fieldRules);
            $properties[$name] = $this->laravelRulesToProperty($list);

            if (in_array('required', $list, true)) {
                $required[] = $name;
            }
        }

        $schema = [
            'type' => 'object',
            'properties' => $properties,
        ];

        if ($required !== []) {
            $schema['required'] = $required;
        }

        return $schema;
    }

    /**
     * @param  list<mixed>  $rules
     * @return array<string, mixed>
     */
    private function laravelRulesToProperty(array $rules): array
    {
        $property = ['type' => 'string'];

        if (in_array('integer', $rules, true)) {
            $property = ['type' => 'integer'];
        } elseif (in_array('boolean', $rules, true)) {
            $property = ['type' => 'boolean'];
        } elseif (in_array('numeric', $rules, true)) {
            $property = ['type' => 'number'];
        } elseif (in_array('array', $rules, true)) {
            $property = ['type' => 'array', 'items' => ['type' => 'string']];
        } elseif (in_array('email', $rules, true)) {
            $property = ['type' => 'string', 'format' => 'email'];
        }

        foreach ($rules as $rule) {
            if (! is_string($rule)) {
                continue;
            }

            if (str_starts_with($rule, 'max:') && ($property['type'] ?? '') === 'string') {
                $property['maxLength'] = (int) substr($rule, 4);
            }

            if (str_starts_with($rule, 'min:') && ($property['type'] ?? '') === 'string') {
                $property['minLength'] = (int) substr($rule, 4);
            }
        }

        return $property;
    }

    /**
     * @return array<string, mixed>
     */
    private function resourceSchema(ResourceDefinition $definition): array
    {
        $properties = [
            'id' => ['type' => 'integer'],
        ];

        foreach ($definition->fields() as $field) {
            if ($field->type === 'secret') {
                continue;
            }

            $properties[$field->name] = $this->fieldProperty($field);
        }

        return [
            'type' => 'object',
            'properties' => $properties,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function resourceInputSchema(ResourceDefinition $definition): array
    {
        $properties = [];
        $required = [];

        foreach ($definition->fields() as $field) {
            if (! $field->fillable) {
                continue;
            }

            $properties[$field->name] = $this->fieldProperty($field);

            if (in_array('required', $field->rules, true)) {
                $required[] = $field->name;
            }
        }

        $schema = [
            'type' => 'object',
            'properties' => $properties,
        ];

        if ($required !== []) {
            $schema['required'] = $required;
        }

        return $schema;
    }

    /**
     * @return array<string, mixed>
     */
    private function fieldProperty(Field $field): array
    {
        return match ($field->type) {
            'integer', 'link', 'money' => ['type' => 'integer'],
            'boolean' => ['type' => 'boolean'],
            'date' => ['type' => 'string', 'format' => 'date'],
            'text' => ['type' => 'string'],
            'enum' => [
                'type' => 'string',
                'enum' => array_map(static fn ($v) => (string) $v, $field->options),
            ],
            'secret' => ['type' => 'string', 'format' => 'password'],
            default => ['type' => 'string'],
        };
    }

    /**
     * @param  array<string, mixed>  $operation
     * @return array<string, mixed>
     */
    private function withSecurity(array $operation, ResourceDefinition $definition, string $op, string $ability): array
    {
        $rules = $definition->allow();
        $rule = $rules[$op] ?? $rules[$ability] ?? $rules['*'] ?? null;

        if ($rule === null || $rule === true || $rule === 'guest') {
            return $operation;
        }

        if ($rule === false || $rule === 'auth' || $rule === 'owner' || is_string($rule)) {
            $operation['security'] = [[
                'sanctum' => [$definition->name().'.'.$op],
            ]];
            $operation['x-boom-allow'] = is_bool($rule) ? ($rule ? 'true' : 'false') : $rule;
        }

        return $operation;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function listParameters(ResourceDefinition $definition): array
    {
        $params = [
            [
                'name' => 'sort',
                'in' => 'query',
                'required' => false,
                'schema' => ['type' => 'string'],
                'description' => 'Comma-separated fields, prefix - for desc',
            ],
        ];

        foreach ($definition->fields() as $field) {
            if (! $field->filterable) {
                continue;
            }

            $params[] = [
                'name' => $field->name,
                'in' => 'query',
                'required' => false,
                'schema' => $this->fieldProperty($field),
            ];
        }

        return $params;
    }

    private function routeNeedsAuth(object $owner, Route $route): bool
    {
        if (in_array('auth', $route->middleware, true)) {
            return true;
        }

        if (! is_string($route->handler) || ! method_exists($owner, $route->handler)) {
            return false;
        }

        foreach ((new ReflectionMethod($owner, $route->handler))->getAttributes(\LaraBoom\Attributes\Allow::class) as $attribute) {
            $allow = $attribute->newInstance();
            $rule = $allow->action !== '*' && in_array($allow->action, ['auth', 'owner'], true)
                ? $allow->action
                : $allow->rule;

            if ($rule === 'auth' || $rule === 'owner') {
                return true;
            }
        }

        return false;
    }

    private function schemaName(ResourceDefinition $definition): string
    {
        return str_replace(' ', '', ucwords(str_replace('_', ' ', $definition->name())));
    }

    /**
     * @return array<string, mixed>
     */
    private function jsonBody(string $schema): array
    {
        return [
            'required' => true,
            'content' => [
                'application/json' => [
                    'schema' => ['$ref' => '#/components/schemas/'.$schema],
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function idParam(): array
    {
        return [
            'name' => 'id',
            'in' => 'path',
            'required' => true,
            'schema' => ['type' => 'integer'],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function pathParams(string $uri): array
    {
        preg_match_all('/\{([^}]+)\}/', $uri, $matches);
        $params = [];

        foreach ($matches[1] as $name) {
            $params[] = [
                'name' => $name,
                'in' => 'path',
                'required' => true,
                'schema' => ['type' => 'string'],
            ];
        }

        return $params;
    }

    private function openapiPath(string $uri): string
    {
        return preg_replace('/\{(\w+)\?\}/', '{$1}', $uri) ?: $uri;
    }

    /**
     * @param  array<string, array<string, mixed>>  $paths
     * @param  array<string, array<string, mixed>>  $extra
     */
    private function mergePath(array &$paths, array $extra): void
    {
        foreach ($extra as $path => $ops) {
            $paths[$path] = array_merge($paths[$path] ?? [], $ops);
        }
    }

    /**
     * Minimal YAML encoder for OpenAPI docs (no external deps).
     *
     * @param  mixed  $data
     */
    private function toYaml(mixed $data, int $indent = 0): string
    {
        if (! is_array($data)) {
            return $this->yamlScalar($data);
        }

        if ($data === []) {
            return '{}';
        }

        $isList = array_is_list($data);
        $lines = [];
        $pad = str_repeat('  ', $indent);

        foreach ($data as $key => $value) {
            if ($isList) {
                if (is_array($value)) {
                    $lines[] = $pad.'-';
                    $nested = $this->toYaml($value, $indent + 1);
                    foreach (explode("\n", $nested) as $line) {
                        if ($line !== '') {
                            $lines[] = $line;
                        }
                    }
                } else {
                    $lines[] = $pad.'- '.$this->yamlScalar($value);
                }

                continue;
            }

            if (is_array($value)) {
                if ($value === []) {
                    $lines[] = $pad.$key.': {}';
                } elseif (array_is_list($value) && $value !== [] && ! is_array($value[0] ?? null)) {
                    $lines[] = $pad.$key.':';
                    foreach ($value as $item) {
                        $lines[] = $pad.'  - '.$this->yamlScalar($item);
                    }
                } else {
                    $lines[] = $pad.$key.':';
                    $lines[] = rtrim($this->toYaml($value, $indent + 1));
                }
            } else {
                $lines[] = $pad.$key.': '.$this->yamlScalar($value);
            }
        }

        return implode("\n", $lines)."\n";
    }

    private function yamlScalar(mixed $value): string
    {
        if ($value === null) {
            return 'null';
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        $string = (string) $value;

        if ($string === '' || preg_match('/[:#{}[\],&*?|<>=!%@`"\']|\s/', $string)) {
            return json_encode($string, JSON_UNESCAPED_SLASHES);
        }

        return $string;
    }
}
