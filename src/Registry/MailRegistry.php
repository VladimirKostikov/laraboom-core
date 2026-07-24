<?php

namespace LaraBoom\Registry;

final class MailRegistry
{
    /**
     * @var list<class-string<\LaraBoom\Definition\Mail>>
     */
    private array $mailables = [];

    /**
     * @param  class-string<\LaraBoom\Definition\Mail>  $mailable
     */
    public function register(string $mailable): void
    {
        if (! in_array($mailable, $this->mailables, true)) {
            $this->mailables[] = $mailable;
        }
    }

    /**
     * @return list<class-string<\LaraBoom\Definition\Mail>>
     */
    public function all(): array
    {
        return $this->mailables;
    }
}
