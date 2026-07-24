<?php

namespace LaraBoom\Tests\Unit\Runtime;

use Illuminate\Database\Eloquent\Model;
use LaraBoom\Attributes\Created;
use LaraBoom\Attributes\Job;
use LaraBoom\Attributes\Migrate;
use LaraBoom\Attributes\On;
use LaraBoom\Definition\Resource;
use LaraBoom\Runtime\JobRunner;
use LaraBoom\Runtime\ModelHooks;
use LaraBoom\Tests\TestCase;
use function LaraBoom\Author\fire;
use function LaraBoom\Author\go;
use function LaraBoom\Author\Text;

final class EntityAttributesTest extends TestCase
{
    public function test_method_job_runs_synchronously_when_queue_false(): void
    {
        EntitySample::$audited = null;

        go([EntitySample::class, 'audit'], 7);

        $this->assertSame(7, EntitySample::$audited);
        $this->assertFalse(JobRunner::queued(JobRunner::target([EntitySample::class, 'audit'])));
    }

    public function test_method_on_listens_to_string_event(): void
    {
        EntitySample::$heard = null;

        $this->app['events']->listen('entity.sample', [EntitySample::class, 'hear']);

        fire('entity.sample', 'ping');

        $this->assertSame('ping', EntitySample::$heard);
    }

    public function test_created_hook_runs_on_model(): void
    {
        EntitySample::$created = null;

        $definition = new EntitySample;
        $model = $definition->newModel();
        $model->forceFill(['name' => 'x']);

        $this->app->make(ModelHooks::class)->dispatch($definition, 'created', $model);

        $this->assertSame('x', EntitySample::$created);
    }
}

#[Migrate]
final class EntitySample extends Resource
{
    public static mixed $audited = null;

    public static mixed $heard = null;

    public static mixed $created = null;

    public function fields(): array
    {
        return [
            Text('name', needed: true),
        ];
    }

    #[Job(queue: false)]
    public function audit(int $id): void
    {
        self::$audited = $id;
    }

    #[On('entity.sample')]
    public function hear(string $payload): void
    {
        self::$heard = $payload;
    }

    #[Created]
    public function track(Model $model): void
    {
        self::$created = $model->name;
    }
}
