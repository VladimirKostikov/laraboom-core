<?php

namespace LaraBoom\Discovery;

use LaraBoom\Attributes\Account as AccountAttribute;
use LaraBoom\Attributes\Fire;
use LaraBoom\Attributes\Job;
use LaraBoom\Attributes\Mail;
use LaraBoom\Attributes\Notice;
use LaraBoom\Auth\Account;
use LaraBoom\Contracts\ResourceDefinition;
use LaraBoom\Definition\Path;
use LaraBoom\Registry\EventRegistry;
use LaraBoom\Registry\JobRegistry;
use LaraBoom\Registry\MailRegistry;
use LaraBoom\Registry\NoticeRegistry;
use LaraBoom\Registry\ResourceRegistry;
use LaraBoom\Registry\RouteRegistry;
use LaraBoom\Support\AttributeScanner;
use LaraBoom\Support\ClassScanner;
use ReflectionClass;

final class BoomDiscovery
{
    public function __construct(
        private readonly ResourceRegistry $resources,
        private readonly RouteRegistry $routes,
        private readonly EventRegistry $events,
        private readonly JobRegistry $jobs,
        private readonly MailRegistry $mail,
        private readonly NoticeRegistry $notices,
    ) {}

    public function discover(): void
    {
        $this->discoverResources();
        $this->discoverPaths();
        $this->discoverAttributed();
    }

    private function discoverResources(): void
    {
        foreach (ClassScanner::in(app_path('Resources'), 'App\\Resources', ResourceDefinition::class) as $class) {
            $definition = app()->make($class);
            $this->resources->register($definition);

            if ((new ReflectionClass($class))->getAttributes(AccountAttribute::class) !== []) {
                Account::bind($definition);
            }
        }
    }

    private function discoverPaths(): void
    {
        foreach (ClassScanner::in(app_path('Routes'), 'App\\Routes', Path::class) as $class) {
            $this->routes->add(app()->make($class));
        }
    }

    private function discoverAttributed(): void
    {
        $root = app_path();

        foreach (AttributeScanner::classes($root, 'App', Job::class) as $class) {
            $this->jobs->register($class);
        }

        foreach (AttributeScanner::classes($root, 'App', Fire::class) as $class) {
            $this->events->register($class);
        }

        foreach (AttributeScanner::classes($root, 'App', Mail::class) as $class) {
            $this->mail->register($class);
        }

        foreach (AttributeScanner::classes($root, 'App', Notice::class) as $class) {
            $this->notices->register($class);
        }
    }
}
