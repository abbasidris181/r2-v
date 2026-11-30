<?php

namespace App\Console\Commands;

use App\Jobs\CheckInstantIpeStatus;
use App\Jobs\SubmitInstantIpeRequest;
use App\Models\InstantIpeRequest;
use Illuminate\Console\Command;

class DispatchInstantIpeWork extends Command
{
    protected $signature = 'ipe:dispatch';

    protected $description = 'Queue pending Instant IPE submissions and due status checks';

    public function handle(): int
    {
        if (! filled(config('services.verify.url')) || ! filled(config('services.verify.token'))) {
            return self::SUCCESS;
        }

        foreach (InstantIpeRequest::query()->where('status', 'queued')->whereNull('dispatch_started_at')->oldest('id')->limit(100)->pluck('id') as $id) {
            SubmitInstantIpeRequest::dispatch($id);
        }

        $due = InstantIpeRequest::query()->whereNotNull('dispatch_started_at')->whereNull('refunded_at')
            ->whereIn('status', ['submitting', 'pending', 'unconfirmed'])
            ->where('next_check_at', '<=', now())->oldest('next_check_at')->limit(100)->get(['id', 'next_check_at']);
        foreach ($due as $request) {
            CheckInstantIpeStatus::dispatch($request->id, $request->next_check_at->timestamp);
        }

        return self::SUCCESS;
    }
}
