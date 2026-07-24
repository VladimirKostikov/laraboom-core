<?php

namespace LaraBoom\Registry;

final class NoticeRegistry
{
    /**
     * @var list<class-string<\LaraBoom\Definition\Notice>>
     */
    private array $notices = [];

    /**
     * @param  class-string<\LaraBoom\Definition\Notice>  $notice
     */
    public function register(string $notice): void
    {
        if (! in_array($notice, $this->notices, true)) {
            $this->notices[] = $notice;
        }
    }

    /**
     * @return list<class-string<\LaraBoom\Definition\Notice>>
     */
    public function all(): array
    {
        return $this->notices;
    }
}
