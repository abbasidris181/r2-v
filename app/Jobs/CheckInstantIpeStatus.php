<?php

namespace App\Jobs;

use App\InstantIpeService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class CheckInstantIpeStatus implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 0;

    public int $timeout = 40;

    public int $backoff = 60;

    public int $uniqueFor = 300;

    public function __construct(public int $requestId, public int $dueAt)
    {
        $this->onConnection('instant_ipe');
        $this->onQueue('instant-ipe-status');
        $this->beforeCommit();
    }

    public function uniqueId(): string
    {
        return (string) ($this->requestId.':'.$this->dueAt);
    }

    public function handle(InstantIpeService $service): void
    {
        if (! $service->checkRequest($this->requestId, $this->dueAt)) {
            $this->release(60);
        }
    }
}
