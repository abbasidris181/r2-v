<?php

namespace App\Http\Controllers\Services;

use App\BulkIdentifiers;
use App\Http\Controllers\ServicePageController;
use App\Models\PersonalizationRequest;
use App\Models\ServicePrice;
use App\PersonalizationService;
use App\ServiceAvailability;
use App\SlipDownloadService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PersonalizationController extends ServicePageController
{
    public function show(Request $request): View
    {
        $this->initialize();
        if ($request->filled('result')) {
            $this->viewResult($request->string('result')->toString());
        }
        $this->readInput($request->old(), ['trackingId']);
        $this->restoreFeedback($request);

        return $this->page($request);
    }

    public function handleSubmit(Request $request): RedirectResponse|View
    {
        $this->initialize();
        $this->readInput($request->all(), ['trackingId']);
        $this->submit(app(PersonalizationService::class));

        return $this->finish($request, 'personalization', []);
    }

    public function handleCheckResult(Request $request): RedirectResponse|View
    {
        $this->initialize();
        $this->checkResult((string) $request->route('reference'), app(PersonalizationService::class));

        return $this->finish($request, 'personalization', ['result' => $request->route('reference')]);
    }

    public string $trackingId = '';

    public string $selectedReference = '';

    public string $notice = '';

    private function initialize(): void
    {
        abort_unless(Auth::check(), 403);
        ServiceAvailability::assertEnabled('personalization');
    }

    private function submit(PersonalizationService $provider): void
    {
        abort_unless(Auth::check(), 403);
        $this->notice = '';
        $this->selectedReference = '';
        $this->validate(['trackingId' => ['required', 'string', 'max:2000']]);
        $ids = BulkIdentifiers::parse($this->trackingId, 'trackingId', '/\A[A-Za-z0-9]{15}\z/');
        if (count($ids) > 1) {
            $queued = $provider->submitBulk(Auth::user(), $ids);
            $existing = count($ids) - $queued;
            $this->notice = "{$queued} queued, {$existing} already in your history.";
            $this->toast('pending', $this->notice);

            return;
        }
        $record = $provider->submit(Auth::user(), $ids[0]);
        $this->notice = $record->last_error === null ? 'submission successful' : '';
        if ($record->last_error !== null) {
            $this->addError('personalization', $record->last_error);
        }

        $this->showRequestStatus($record);
    }

    private function checkResult(string $reference, PersonalizationService $provider): void
    {
        abort_unless(Auth::check(), 403);
        $this->notice = '';
        $record = $provider->check(Auth::user(), $reference);
        $this->selectedReference = $record->reference;
        if ($record->last_error !== null) {
            $this->toast('error', $record->last_error);
        } else {
            $this->notice = $record->provider_status ?? $record->statusLabel();
            $this->showRequestStatus($record);
        }
    }

    private function showRequestStatus(PersonalizationRequest $record): void
    {
        $this->toast(...match ($record->status) {
            'successful' => ['success', 'Personalization completed.'],
            'failed' => ['error', 'Personalization failed. Check your history for details.'],
            default => ['pending', 'Personalization is awaiting confirmation.'],
        });
    }

    public function viewResult(string $reference): void
    {
        abort_unless(Auth::check() && Auth::user()->fresh()->is_active, 403);
        $record = PersonalizationRequest::query()->where('user_id', Auth::id())->where('reference', $reference)->firstOrFail();
        $this->selectedReference = $record->reference;
    }

    protected function render(): View
    {
        $downloads = app(SlipDownloadService::class);
        $selected = $this->selectedReference === '' ? null : PersonalizationRequest::query()
            ->where('user_id', Auth::id())->where('reference', $this->selectedReference)->first();

        return view('portal.personalization', ['canSubmit' => ServiceAvailability::canSubmit('personalization', 'tracking'), 'price' => ServicePrice::amountFor('personalization', 'tracking'),
            'history' => PersonalizationRequest::query()->where('user_id', Auth::id())->latest('id')->limit(20)->get(),
            'selected' => $selected,
            'slips' => $selected?->status === 'successful' && $selected->result !== null ? $downloads->optionsFor($selected) : [],
        ]);
    }
}
