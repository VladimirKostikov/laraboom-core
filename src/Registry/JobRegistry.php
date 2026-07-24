<?php

namespace LaraBoom\Registry;

final class JobRegistry
{
    /**
     * @var list<class-string<\LaraBoom\Definition\Job>>
     */
    private array $jobs = [];

    /**
     * @param  class-string<\LaraBoom\Definition\Job>  $job
     */
    public function register(string $job): void
    {
        if (! in_array($job, $this->jobs, true)) {
            $this->jobs[] = $job;
        }
    }

    /**
     * @return list<class-string<\LaraBoom\Definition\Job>>
     */
    public function all(): array
    {
        return $this->jobs;
    }
}
