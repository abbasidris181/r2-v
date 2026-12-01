<?php

namespace App\Http\Controllers\Services;

use App\Http\Controllers\ServicePageController;
use App\InstantIpeService;
use App\Jobs\SubmitInstantIpeRequest;
use App\Models\InstantIpeRequest;
use App\Models\InstantIpeSubmission;
use App\Models\ServicePrice;
use App\ServiceAvailability;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class InstantIpeController extends ServicePageController
{
    public function show(Request $request): View
    {
        $this->initialize();
        $this->readInput($request->query(), ['mode']);
        if ($request->filled('batch')) {
            $this->viewBatch($request->string('batch')->toString());
        }
        $this->readInput($request->old(), ['mode', 'trackingInput']);
        $this->restoreFeedback($request);

        return $this->page($request);
    }

    public function handleSubmit(Request $request): RedirectResponse|View
    {
        $this->initialize();
        $this->readInput($request->all(), ['mode', 'trackingInput', 'requestKey']);
        if ($request->boolean('_configure')) {
            return $this->page($request);
        }
        $this->submit(app(InstantIpeService::class));
        $this->queueBatch();

        return $this->finish($request, 'ipe.instant', []);
    }

    public function handleCheckStatus(Request $request): RedirectResponse|View
    {
        $this->initialize();
        $this->checkStatus((int) $request->route('entry'), app(InstantIpeService::class));

        return $this->finish($request, 'ipe.instant', []);
    }

    public string $requestKey = '';

    public ?string $reportBatchId = null;

    public int $submittedCount = 0;

    public int $totalCharged = 0;

    public string $mode = 'single';

    public string $trackingInput = '';

    /** @var list<string> */
    public array $trackingIds = [];

    public ?string $batchId = null;

    public string $preparedInput = '';

    public bool $showAvailability = false;

    private function initialize(): void
    {
        abort_unless(Auth::check(), 403);
        ServiceAvailability::assertEnabled('instant-ipe');
        $this->requestKey = (string) Str::uuid();
    }

    private function submit(InstantIpeService $service): void
    {
        abort_unless(Auth::check(), 403);
        $this->showAvailability = false;
        ServiceAvailability::validateSubmission('instant-ipe', $this->mode);

        $this->reset('trackingIds', 'batchId', 'preparedInput', 'showAvailability');
        $this->trackingInput = strtoupper(trim($this->trackingInput));

        if ($this->trackingInput !== '') {
            if ($this->mode === 'bulk') {
                $tokens = preg_split('/[\s,;]+/', $this->trackingInput, -1, PREG_SPLIT_NO_EMPTY);

                foreach ($tokens as $token) {
                    $parts = preg_match('/\A[A-Z0-9]+\z/', $token) === 1 ? str_split($token, 15) : [$token];
                    array_push($this->trackingIds, ...$parts);
                }
            } else {
                $this->trackingIds = [$this->trackingInput];
            }
        }

        $this->trackingInput = implode("\n", $this->trackingIds);

        $this->validate([
            'mode' => ['required', 'in:single,bulk'],
            'trackingIds' => ['required', 'array', 'min:1'],
            'trackingIds.*' => ['required', 'string', 'regex:/\A[A-Z0-9]{15}\z/', 'distinct:strict'],
        ], [
            'trackingIds.required' => 'Enter at least one 15-character tracking ID.',
            'trackingIds.*.regex' => 'Tracking ID on line :position must contain exactly 15 letters or digits.',
        ]);

        $submission = $service->submit(Auth::user(), $this->mode, $this->trackingIds, $this->requestKey);
        $this->batchId = $submission->batch_id;
        $this->totalCharged = $submission->requests->sum('price');
        $this->submittedCount = $submission->requests->count();
        $this->requestKey = (string) Str::uuid();

        $this->reset('trackingInput', 'preparedInput');
        $this->showAvailability = true;
        if (count($this->trackingIds) === 1) {
            $record = $submission->requests->sole();
            $service->submitRequest($record->id);
            $this->showRequestStatus($record->refresh());

            return;
        }
        $this->toast('pending', 'Instant IPE batch received. Check your history for updates.');
    }

    private function showRequestStatus(InstantIpeRequest $record): void
    {
        $this->toast(...match ($record->status) {
            'successful' => ['success', 'Instant IPE request completed.'],
            'failed' => ['error', 'Instant IPE request failed. Check your history for details.'],
            default => ['pending', 'Instant IPE request received. Check your history for updates.'],
        });
    }

    private function checkStatus(int $requestId, InstantIpeService $service): void
    {
        abort_unless(Auth::check(), 403);
        ServiceAvailability::assertEnabled('instant-ipe');
        $record = InstantIpeRequest::query()->where('user_id', Auth::id())->findOrFail($requestId);
        if (! $record->canCheck()) {
            $this->addError('statusCheck', 'This request is awaiting submission, still submitting, or already finished.');

            return;
        }
        $rateKey = 'instant-ipe-check:'.Auth::id();
        if (RateLimiter::tooManyAttempts($rateKey, 20)) {
            $this->addError('statusCheck', 'Too many status checks. Please wait a minute.');

            return;
        }
        RateLimiter::hit($rateKey, 60);
        if (! $service->checkRequest($record->id)) {
            $this->addError('statusCheck', 'A status check is already running or was completed recently. Please wait a few seconds.');
        }

        $this->showRequestStatus($record->refresh());
    }

    public function viewBatch(string $batchId): void
    {
        abort_unless(Auth::check(), 403);
        abort_unless(preg_match('/\A[0-9]{8}\z/', $batchId) === 1, 404);
        InstantIpeSubmission::query()->where('user_id', Auth::id())->where('batch_id', $batchId)->firstOrFail();
        $this->reportBatchId = $batchId;
    }

    /** @return array{batch_id: string, lines: string, total: int, successful: int, failed: int, pending: int}|null */
    private function batchReport(): ?array
    {
        if ($this->reportBatchId === null) {
            return null;
        }
        $batch = InstantIpeSubmission::query()->where('user_id', Auth::id())->where('batch_id', $this->reportBatchId)->firstOrFail();
        $records = $batch->requests()->where('user_id', Auth::id())->orderBy('id')->get();
        $successful = $records->where('status', 'successful')->count();
        $failed = $records->where('status', 'failed')->count();
        $lines = $records->map(function (InstantIpeRequest $request): string {
            $line = $request->tracking_id;
            $reply = $request->reply === null ? '' : preg_replace('/\R/u', ' ', $request->reply);
            if ($reply !== '' || $request->nin !== null) {
                $line .= '='.$reply;
                if ($request->nin !== null) {
                    $line .= '='.$request->nin;
                }
            }

            return $line;
        })->implode("\n");

        return ['batch_id' => $batch->batch_id, 'lines' => $lines, 'total' => $records->count(), 'successful' => $successful, 'failed' => $failed, 'pending' => $records->count() - $successful - $failed];
    }

    private function queueBatch(): void
    {
        if ($this->batchId === null || count($this->trackingIds) < 2) {
            return;
        }

        $batch = InstantIpeSubmission::query()->where('user_id', Auth::id())->where('batch_id', $this->batchId)->firstOrFail();
        foreach ($batch->requests()->where('status', 'queued')->pluck('id') as $id) {
            SubmitInstantIpeRequest::dispatch($id);
        }
    }

    protected function render(): View
    {
        return view('portal.instant-ipe', ['canSubmit' => ServiceAvailability::canSubmit('instant-ipe', $this->mode), 'batchReport' => $this->batchReport(), 'price' => ServicePrice::amountFor('instant-ipe', $this->mode), 'history' => InstantIpeRequest::query()->with('submission:id,batch_id')->where('user_id', Auth::id())->latest('id')->paginate(20)->withQueryString()]);
    }
}
