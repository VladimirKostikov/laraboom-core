<?php

namespace LaraBoom\Http;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use LaraBoom\Contracts\ResourceDefinition;
use LaraBoom\Registry\ResourceRegistry;
use LaraBoom\Runtime\CrudHandler;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class ResourceController
{
    public function __construct(
        private readonly ResourceRegistry $registry,
        private readonly CrudHandler $handler,
    ) {}

    public function index(Request $request, string $resource): JsonResponse
    {
        $definition = $this->resolve($resource);

        return response()->json($this->handler->paginate($definition, $request));
    }

    public function show(string $resource, int|string $id): JsonResponse
    {
        $definition = $this->resolve($resource);

        return response()->json($this->handler->findOrFail($definition, $id));
    }

    public function store(Request $request, string $resource): JsonResponse
    {
        $definition = $this->resolve($resource);
        $model = $this->handler->store($definition, $request);

        return response()->json($model, 201);
    }

    public function update(Request $request, string $resource, int|string $id): JsonResponse
    {
        $definition = $this->resolve($resource);
        $model = $this->handler->update($definition, $request, $id);

        return response()->json($model);
    }

    public function destroy(string $resource, int|string $id): Response
    {
        $definition = $this->resolve($resource);
        $this->handler->destroy($definition, $id);

        return response()->noContent();
    }

    private function resolve(string $resource): ResourceDefinition
    {
        if (! $this->registry->has($resource)) {
            throw new NotFoundHttpException("Unknown resource [{$resource}].");
        }

        return $this->registry->get($resource);
    }
}
