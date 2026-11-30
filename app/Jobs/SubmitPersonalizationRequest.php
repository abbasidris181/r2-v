<?php

namespace App\Jobs;

use App\PersonalizationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SubmitPersonalizationRequest implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public int $requestId) {}

    public function handle(PersonalizationService $service): void
    {
        $service->sendQueued($this->requestId);
    }
}
