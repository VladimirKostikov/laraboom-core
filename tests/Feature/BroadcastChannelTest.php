<?php

namespace LaraBoom\Tests\Feature;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use LaraBoom\Attributes\Broadcast as BroadcastAttribute;
use LaraBoom\Attributes\Channel;
use LaraBoom\Attributes\Migrate;
use LaraBoom\Definition\Resource;
use LaraBoom\Runtime\BroadcastNowRunner;
use LaraBoom\Runtime\BroadcastRunner;
use LaraBoom\Tests\TestCase;
use function LaraBoom\Author\broadcast;
use function LaraBoom\Author\Text;

#[Migrate]
final class LiveTag extends Resource
{
    public function fields(): array
    {
        return [
            Text('name', needed: true),
        ];
    }

    #[Channel('live-tags.{id}')]
    public function listenLiveTag(?object $user, int $id): bool
    {
        return $user !== null && (int) $user->id === $id;
    }

    #[BroadcastAttribute('live-tags.{id}', now: true, as: 'tag.live')]
    public function tagLive(Model $tag): array
    {
        return [
            'id' => $tag->id,
            'name' => $tag->name,
        ];
    }
}

final class BroadcastChannelTest extends TestCase
{
    public function test_broadcast_helper_emits_private_channel_payload(): void
    {
        Event::fake([BroadcastNowRunner::class, BroadcastRunner::class]);

        $this->dropTable('live_tags');
        $this->syncResource(new LiveTag);

        $tag = (new LiveTag)->query()->create(['name' => 'alpha']);

        broadcast([LiveTag::class, 'tagLive'], $tag);

        Event::assertDispatched(BroadcastNowRunner::class, function (BroadcastNowRunner $event) use ($tag): bool {
            $channels = $event->broadcastOn();

            return $event->broadcastAs() === 'tag.live'
                && $event->broadcastWith() === ['id' => $tag->id, 'name' => 'alpha']
                && count($channels) === 1
                && $channels[0] instanceof PrivateChannel
                && $channels[0]->name === 'private-live-tags.'.$tag->id;
        });
    }

    public function test_channel_attribute_authorizes_subscriber(): void
    {
        $resource = new LiveTag;
        $user = (object) ['id' => 7];

        $this->assertTrue($resource->listenLiveTag($user, 7));
        $this->assertFalse($resource->listenLiveTag($user, 8));
        $this->assertFalse($resource->listenLiveTag(null, 7));
    }
}
