<?php

namespace LaraBoom\Runtime;

use Illuminate\Notifications\Notification;
use LaraBoom\Attributes\Notice as NoticeAttribute;
use ReflectionClass;
use ReflectionMethod;

final class NoticeRunner extends Notification
{
    /**
     * @param  object|array{0: class-string, 1: string}  $notice
     * @param  list<mixed>  $args
     */
    public function __construct(
        public object|array $notice,
        public array $args = [],
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        if (is_array($this->notice)) {
            [$class, $method] = $this->notice;
            $attrs = (new ReflectionMethod($class, $method))->getAttributes(NoticeAttribute::class);

            return $attrs !== [] ? $attrs[0]->newInstance()->via : ['database'];
        }

        $attrs = (new ReflectionClass($this->notice))->getAttributes(NoticeAttribute::class);

        if ($attrs !== []) {
            return $attrs[0]->newInstance()->via;
        }

        if (method_exists($this->notice, 'via')) {
            return $this->notice->via($notifiable);
        }

        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        if (is_array($this->notice)) {
            [$class, $method] = $this->notice;
            $result = app($class)->{$method}($notifiable, ...$this->args);

            return is_array($result) ? $result : ['message' => (string) $result];
        }

        if (method_exists($this->notice, 'data')) {
            return $this->notice->data($notifiable);
        }

        if (method_exists($this->notice, 'toArray')) {
            return $this->notice->toArray($notifiable);
        }

        return [];
    }
}
