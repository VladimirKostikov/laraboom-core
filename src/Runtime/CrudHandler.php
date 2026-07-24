<?php

namespace LaraBoom\Runtime;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use LaraBoom\Auth\Access;
use LaraBoom\Contracts\ResourceDefinition;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class CrudHandler
{
    public function __construct(
        private readonly ListQuery $listQuery,
    ) {}

    public function paginate(ResourceDefinition $definition, ?Request $request = null): LengthAwarePaginator
    {
        $this->assertAllows($definition, 'index');
        $this->authorize($definition, 'viewAny');

        $request ??= request();
        $query = $definition->query();
        $this->listQuery->apply($definition, $query, $request);

        return $query
            ->paginate(15)
            ->through(fn (Model $model) => $definition->present($model));
    }

    public function findOrFail(ResourceDefinition $definition, int|string $id): array
    {
        $this->assertAllows($definition, 'show');
        $model = $this->locate($definition, $id);
        $this->authorize($definition, 'view', $model);

        return $definition->present($model);
    }

    public function locate(ResourceDefinition $definition, int|string $id): Model
    {
        return $this->find($definition, $id);
    }

    public function store(ResourceDefinition $definition, Request $request): array
    {
        $this->assertAllows($definition, 'store');
        $this->authorize($definition, 'create');

        $request->merge(array_filter(
            $definition->defaults(),
            static fn ($value, $key) => ! $request->filled($key),
            ARRAY_FILTER_USE_BOTH,
        ));

        $payload = $this->validated($definition, $request, 'store');

        $model = $definition->query()->create($payload);

        return $definition->present($model);
    }

    public function update(ResourceDefinition $definition, Request $request, int|string $id): array
    {
        $this->assertAllows($definition, 'update');
        $model = $this->find($definition, $id);
        $this->authorize($definition, 'update', $model);

        $payload = $this->validated($definition, $request, 'update');
        $model->fill($payload)->save();

        return $definition->present($model->fresh());
    }

    public function destroy(ResourceDefinition $definition, int|string $id): void
    {
        $this->assertAllows($definition, 'destroy');
        $model = $this->find($definition, $id);
        $this->authorize($definition, 'delete', $model);

        $model->delete();
    }

    private function find(ResourceDefinition $definition, int|string $id): Model
    {
        $model = $definition->query()->find($id);

        if (! $model) {
            throw new NotFoundHttpException("Record [{$id}] not found.");
        }

        return $model;
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(ResourceDefinition $definition, Request $request, string $operation): array
    {
        $input = $request->all();

        if ($operation === 'update') {
            foreach ($definition->fields() as $field) {
                if ($field->type === 'secret' && blank($input[$field->name] ?? null)) {
                    unset($input[$field->name]);
                }
            }
        }

        $validator = Validator::make(
            $input,
            $definition->validationRules($operation),
        );

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $payload = $validator->validated();

        foreach ($definition->fields() as $field) {
            if ($field->type !== 'file') {
                continue;
            }

            $file = $request->file($field->name);

            if ($file !== null) {
                $payload[$field->name] = $file->store('uploads', 'public');
            } else {
                unset($payload[$field->name]);
            }
        }

        return $payload;
    }

    private function assertAllows(ResourceDefinition $definition, string $operation): void
    {
        if (! $definition->allows($operation)) {
            throw new NotFoundHttpException("Operation [{$operation}] is not available.");
        }
    }

    private function authorize(ResourceDefinition $definition, string $ability, ?Model $model = null): void
    {
        $rules = $definition->allow();
        $rule = $rules[$ability] ?? $rules[$this->operationFor($ability)] ?? null;

        if ($rule === null) {
            return;
        }

        Access::assert($rule, $model, $definition);
    }

    private function operationFor(string $ability): string
    {
        return match ($ability) {
            'viewAny' => 'index',
            'view' => 'show',
            'create' => 'store',
            'update' => 'update',
            'delete' => 'destroy',
            default => $ability,
        };
    }
}
