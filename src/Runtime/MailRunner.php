<?php

namespace LaraBoom\Runtime;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use LaraBoom\Attributes\Mail as MailAttribute;
use ReflectionClass;
use ReflectionMethod;

final class MailRunner extends Mailable
{
    use Queueable;
    use SerializesModels;

    /**
     * @param  object|array{0: class-string, 1: string}  $mail
     * @param  list<mixed>  $args
     */
    public function __construct(
        public object|array $mail,
        public array $args = [],
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->title());
    }

    public function content(): Content
    {
        return new Content(htmlString: $this->body());
    }

    private function title(): string
    {
        if (is_array($this->mail)) {
            [$class, $method] = $this->mail;
            $attrs = (new ReflectionMethod($class, $method))->getAttributes(MailAttribute::class);

            return $attrs !== [] ? $attrs[0]->newInstance()->title : $method;
        }

        $attrs = (new ReflectionClass($this->mail))->getAttributes(MailAttribute::class);

        return $attrs !== [] ? $attrs[0]->newInstance()->title : class_basename($this->mail);
    }

    private function body(): string
    {
        if (is_array($this->mail)) {
            [$class, $method] = $this->mail;

            return (string) app($class)->{$method}(...$this->args);
        }

        return method_exists($this->mail, 'body')
            ? (string) $this->mail->body(...$this->args)
            : '';
    }
}
