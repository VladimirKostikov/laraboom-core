<?php

namespace LaraBoom\Author;

use Closure;
use LaraBoom\Definition\Examples;
use LaraBoom\Definition\Field;
use LaraBoom\Definition\Route;
use LaraBoom\Support\Share;

function Text(
    string $name,
    bool $needed = false,
    ?int $max = null,
    mixed $starts_as = null,
    bool $unique = false,
    bool $index = false,
): Field {
    return Finish(
        Field::string($name),
        needed: $needed,
        max: $max,
        starts_as: $starts_as,
        nullableWhenOptional: true,
        unique: $unique,
        index: $index,
    );
}

function Story(
    string $name,
    bool $needed = false,
    ?int $max = null,
    mixed $starts_as = null,
    bool $unique = false,
    bool $index = false,
): Field {
    return Finish(
        Field::text($name),
        needed: $needed,
        max: $max,
        starts_as: $starts_as,
        nullableWhenOptional: true,
        unique: $unique,
        index: $index,
    );
}

function Email(
    string $name,
    bool $needed = true,
    ?int $max = 255,
    bool $unique = false,
): Field {
    $rules = ['email'];

    if ($needed) {
        array_unshift($rules, 'required');
    } else {
        array_unshift($rules, 'nullable');
    }

    if ($max !== null) {
        $rules[] = "max:{$max}";
    }

    $field = Field::string($name)->rules($rules);

    return $unique ? $field->unique() : $field;
}

function Secret(string $name = 'password', bool $needed = true): Field
{
    $rules = $needed
        ? ['required', 'string', 'min:8']
        : ['nullable', 'string', 'min:8'];

    return Field::secret($name)->rules($rules);
}

function Number(
    string $name,
    bool $needed = false,
    ?int $min = null,
    ?int $max = null,
    mixed $starts_as = null,
): Field {
    $rules = [];

    if ($needed) {
        $rules[] = 'required';
    }

    $rules[] = 'integer';

    if ($min !== null) {
        $rules[] = "min:{$min}";
    }

    if ($max !== null) {
        $rules[] = "max:{$max}";
    }

    $field = Field::integer($name)->rules($rules);

    if ($starts_as !== null) {
        $field = $field->default($starts_as);
    }

    return $field;
}

function YesNo(string $name, mixed $starts_as = false): Field
{
    return Field::boolean($name)->default($starts_as);
}

/**
 * @param  list<string|int>  $options
 */
function OneOf(string $name, array $options, mixed $starts_as = null): Field
{
    $field = Field::enum($name, $options);

    if ($starts_as !== null) {
        $field = $field->default($starts_as);
    }

    return $field;
}

function OnDay(string $name, bool $needed = true): Field
{
    $field = Field::date($name);

    if (! $needed) {
        $field = $field->rules(['nullable', 'date']);
    }

    return $field;
}

/**
 * @param  class-string<\LaraBoom\Contracts\ResourceDefinition>  $to
 */
function Link(
    string $name,
    string $to,
    bool $needed = false,
    ?string $show = null,
): Field {
    $column = str_ends_with($name, '_id') ? $name : $name.'_id';
    $field = Field::link($column, $to, $show);
    $rules = $needed
        ? ['required', ...$field->rules]
        : ['nullable', ...$field->rules];

    return $field->rules($rules);
}

/**
 * @param  class-string<\LaraBoom\Contracts\ResourceDefinition>  $to
 */
function BelongsTo(string $name, string $to, ?string $foreignKey = null): \LaraBoom\Definition\Relation
{
    return \LaraBoom\Definition\Relation::belongsTo($name, $to, $foreignKey);
}

/**
 * @param  class-string<\LaraBoom\Contracts\ResourceDefinition>  $to
 */
function HasMany(string $name, string $to, string $foreignKey): \LaraBoom\Definition\Relation
{
    return \LaraBoom\Definition\Relation::hasMany($name, $to, $foreignKey);
}

function Finish(
    Field $field,
    bool $needed = false,
    ?int $max = null,
    mixed $starts_as = null,
    bool $nullableWhenOptional = false,
    bool $unique = false,
    bool $index = false,
): Field {
    $rules = [];

    if ($needed) {
        $rules[] = 'required';
    } elseif ($nullableWhenOptional) {
        $rules[] = 'nullable';
    }

    if ($max !== null) {
        $rules[] = "max:{$max}";
    }

    if ($rules !== []) {
        $field = $field->rules($rules);
    }

    if ($starts_as !== null) {
        $field = $field->default($starts_as);
    }

    if ($unique) {
        $field = $field->unique();
    } elseif ($index) {
        $field = $field->index();
    }

    return $field;
}

/**
 * @param  array<int|string, mixed>  ...$rows
 */
function Examples(array ...$rows): Examples
{
    return new Examples($rows);
}

/**
 * @return array<string, mixed>
 */
function Sample(mixed ...$fields): array
{
    return $fields;
}

/**
 * @param  string|list<string>|null  $only
 * @param  Closure|string|array{0: class-string, 1: string}|null  $do
 */
function Get(string $uri, Closure|string|array|null $do = null, string|array|null $only = null, ?string $name = null): Route
{
    return Way(['GET'], $uri, $do, $only, $name);
}

/**
 * @param  string|list<string>|null  $only
 * @param  Closure|string|array{0: class-string, 1: string}|null  $do
 */
function Post(string $uri, Closure|string|array|null $do = null, string|array|null $only = null, ?string $name = null): Route
{
    return Way(['POST'], $uri, $do, $only, $name);
}

/**
 * @param  string|list<string>|null  $only
 * @param  Closure|string|array{0: class-string, 1: string}|null  $do
 */
function Put(string $uri, Closure|string|array|null $do = null, string|array|null $only = null, ?string $name = null): Route
{
    return Way(['PUT'], $uri, $do, $only, $name);
}

/**
 * @param  string|list<string>|null  $only
 * @param  Closure|string|array{0: class-string, 1: string}|null  $do
 */
function Patch(string $uri, Closure|string|array|null $do = null, string|array|null $only = null, ?string $name = null): Route
{
    return Way(['PATCH'], $uri, $do, $only, $name);
}

/**
 * @param  string|list<string>|null  $only
 * @param  Closure|string|array{0: class-string, 1: string}|null  $do
 */
function Delete(string $uri, Closure|string|array|null $do = null, string|array|null $only = null, ?string $name = null): Route
{
    return Way(['DELETE'], $uri, $do, $only, $name);
}

/**
 * @param  list<string>  $methods
 * @param  string|list<string>|null  $only
 * @param  Closure|string|array{0: class-string, 1: string}|null  $do
 */
function Way(
    array $methods,
    string $uri,
    Closure|string|array|null $do = null,
    string|array|null $only = null,
    ?string $name = null,
): Route {
    return new Route(
        $methods,
        '/'.trim($uri, '/'),
        $do,
        $only === null ? [] : array_values((array) $only),
        $name,
    );
}

/**
 * @param  list<\LaraBoom\Definition\Route|\LaraBoom\Definition\RouteGroup>  $routes
 * @param  string|list<string>|null  $only
 */
function Group(
    string $prefix,
    array $routes,
    string|array|null $only = null,
    ?string $name = null,
): \LaraBoom\Definition\RouteGroup {
    return new \LaraBoom\Definition\RouteGroup(
        trim($prefix, '/'),
        $routes,
        $only === null ? [] : array_values((array) $only),
        $name,
    );
}

function boom(string $key, mixed $default = null): mixed
{
    return Share::get($key, $default);
}

function fire(object|string $event, mixed ...$payload): void
{
    if (is_string($event)) {
        event($event, $payload);

        return;
    }

    event($event);
}

/**
 * @param  class-string|array{0: class-string, 1: string}  $job
 */
function go(string|array $job, mixed ...$args): mixed
{
    $target = \LaraBoom\Runtime\JobRunner::target($job);
    $runner = new \LaraBoom\Runtime\JobRunner($target, $args);

    if (! \LaraBoom\Runtime\JobRunner::queued($target)) {
        $runner->handle();

        return null;
    }

    return dispatch($runner);
}

/**
 * @param  object|array{0: class-string, 1: string}  $mail
 */
function send(object|array $mail, mixed $to, mixed ...$args): \Illuminate\Mail\SentMessage|null
{
    return \Illuminate\Support\Facades\Mail::to($to)->send(new \LaraBoom\Runtime\MailRunner($mail, $args));
}

/**
 * @param  object|array{0: class-string, 1: string}  $notice
 */
function notify(object $notifiable, object|array $notice, mixed ...$args): void
{
    $notifiable->notify(new \LaraBoom\Runtime\NoticeRunner($notice, $args));
}

/**
 * @param  object|array{0: class-string, 1: string}  $broadcast
 */
function broadcast(object|array $broadcast, mixed ...$args): \Illuminate\Broadcasting\PendingBroadcast
{
    $runner = \LaraBoom\Runtime\BroadcastRunner::immediate($broadcast)
        ? new \LaraBoom\Runtime\BroadcastNowRunner($broadcast, $args)
        : new \LaraBoom\Runtime\BroadcastRunner($broadcast, $args);

    return \broadcast($runner);
}

function remember(string $key, \DateTimeInterface|\DateInterval|int|null $ttl, \Closure $callback): mixed
{
    return \Illuminate\Support\Facades\Cache::remember($key, $ttl, $callback);
}

/**
 * @param  array<string, mixed>  $context
 */
function note(string $message, array $context = [], string $level = 'info'): void
{
    $request = function_exists('request') ? request() : null;
    $requestId = null;

    if ($request !== null) {
        $requestId = $request->headers->get('X-Request-Id')
            ?? $request->attributes->get('request_id');
    }

    $payload = $context;

    if ($requestId !== null && $requestId !== '') {
        $payload['request_id'] = $requestId;
    }

    if (config('logging.channels.boom') !== null) {
        \Illuminate\Support\Facades\Log::channel('boom')->log($level, $message, $payload);

        return;
    }

    \Illuminate\Support\Facades\Log::log($level, $message, $payload);
}

function store(\Illuminate\Http\UploadedFile $file, string $disk = 'public', ?string $path = null): string
{
    return $file->store($path ?? '', $disk);
}

/**
 * @param  array<string, mixed>  $data
 * @param  array<string, mixed>  $rules
 * @return array<string, mixed>
 */
function check(array $data, array $rules): array
{
    return validator($data, $rules)->validate();
}

function Money(
    string $name,
    bool $needed = true,
    string $currency = 'RUB',
    mixed $starts_as = null,
): Field {
    $rules = $needed
        ? ['required', 'integer', 'min:0']
        : ['nullable', 'integer', 'min:0'];

    $field = Field::money($name, $currency)->rules($rules);

    return $starts_as !== null ? $field->default($starts_as) : $field;
}

function Upload(string $name, bool $needed = false, ?string $disk = 'public'): Field
{
    $rules = $needed ? ['required', 'file'] : ['nullable', 'file'];

    return Field::file($name)->rules($rules);
}
