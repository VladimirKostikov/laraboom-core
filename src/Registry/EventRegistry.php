<?php

namespace LaraBoom\Registry;

final class EventRegistry
{
    /**
     * @var list<class-string<\LaraBoom\Definition\Event>>
     */
    private array $events = [];

    /**
     * @param  class-string<\LaraBoom\Definition\Event>  $event
     */
    public function register(string $event): void
    {
        if (! in_array($event, $this->events, true)) {
            $this->events[] = $event;
        }
    }

    /**
     * @return list<class-string<\LaraBoom\Definition\Event>>
     */
    public function all(): array
    {
        return $this->events;
    }
}
