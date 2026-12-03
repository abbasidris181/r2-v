<?php

namespace App\Http\Controllers\Services;

use App\BulkIdentifiers;
use App\Http\Controllers\ServicePageController;
use App\Models\ServicePrice;
use App\Models\ServiceRequest;
use App\ServiceAvailability;
use App\SubmitServiceRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Ramsey\Uuid\Uuid;

class IpeRequestController extends ServicePageController
{
    public function show(Request $request): View
    {
        $this->initialize($request->route('serviceKey', 'ipe-clearing'));
        $this->readInput($request->old(), ['trackingId']);
        $this->restoreFeedback($request);

        return $this->page($request);
    }

    public function handleSubmit(Request $request): RedirectResponse|View
    {
        $this->initialize($request->route('serviceKey', 'ipe-clearing'));
        $this->readInput($request->all(), ['trackingId', 'requestKey']);
        $this->submit(app(SubmitServiceRequest::class));

        return $this->finish($request, $this->service === 'mod-ipe' ? 'ipe.mod' : 'ipe.clearing', []);
    }

    public string $service = 'ipe-clearing';

    public string $trackingId = '';

    public bool $showAvailability = false;

    public string $requestKey = '';

    public string $submittedReference = '';

    public int $submittedCount = 0;

    public int $submittedPriceMinor = 0;

    private function initialize(string $service = 'ipe-clearing'): void
    {
        abort_unless(Auth::check(), 403);
        abort_unless(in_array($service, ['ipe-clearing', 'mod-ipe'], true), 404);

        $this->service = $service;
        ServiceAvailability::assertEnabled($this->service);
        $this->requestKey = (string) Str::uuid();
    }

    private function submit(SubmitServiceRequest $submission): void
    {
        abort_unless(Auth::check(), 403);
        $this->showAvailability = false;
        ServiceAvailability::validateSubmission($this->service, 'tracking');

        $this->trackingId = trim($this->trackingId);

        $pattern = '/\A[A-Za-z0-9]{15}\z/';
        $bulk = $this->service === 'ipe-clearing';
        $this->validate([
            'requestKey' => ['required', 'uuid'],
            'trackingId' => ['required', 'string', $bulk ? 'max:2000' : 'regex:'.$pattern],
        ], [
            'trackingId.required' => 'Enter your 15-character tracking ID.',
            'trackingId.regex' => 'Enter exactly 15 letters or digits for the tracking ID.',
        ]);

        $ids = $bulk ? BulkIdentifiers::parse($this->trackingId, 'trackingId', $pattern) : [$this->trackingId];
        $user = Auth::user();

        [$this->submittedReference, $this->submittedPriceMinor] = DB::transaction(function () use ($ids, $submission, $user): array {
            $total = 0;
            foreach ($ids as $index => $id) {
                $key = $index === 0 ? $this->requestKey : Uuid::uuid5($this->requestKey, 'ipe-clearing:'.$index)->toString();
                $record = $submission->create($user, $this->service, 'tracking', ['tracking_id' => $id], $key);
                $total += $record->quoted_price;
            }

            return [$record->reference, $total];
        }, 3);
        $this->submittedCount = count($ids);
        $this->requestKey = (string) Str::uuid();
        $this->showAvailability = true;
    }

    protected function render(): View
    {
        return view('portal.ipe-request', ['canSubmit' => ServiceAvailability::canSubmit($this->service, 'tracking'),
            'history' => ServiceRequest::query()->where('user_id', Auth::id())->where('service', $this->service)->latest('id')->limit(20)->get(),
            'price' => ServicePrice::amountFor($this->service, 'tracking'),
            'serviceName' => $this->service === 'ipe-clearing' ? 'IPE Clearing' : 'MOD-IPE',
        ]);
    }
}
