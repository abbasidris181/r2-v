<?php

namespace App\Http\Controllers\Services;

use App\DemographicsSearchInput;
use App\Http\Controllers\ServicePageController;
use App\Models\ServicePrice;
use App\Models\ServiceRequest;
use App\ServiceAvailability;
use App\SubmitServiceRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class DemographicsSearchController extends ServicePageController
{
    public function show(Request $request): View
    {
        $this->initialize();
        $this->readInput($request->old(), ['details']);
        $this->restoreFeedback($request);

        return $this->page($request);
    }

    public function handleSubmit(Request $request): RedirectResponse|View
    {
        $this->initialize();
        $this->readInput($request->all(), ['details', 'requestKey']);
        $this->submit(app(SubmitServiceRequest::class));

        return $this->finish($request, 'demographics.search', []);
    }

    /** @var array<string, string> */
    public array $details = [];

    public string $requestKey = '';

    public string $submittedReference = '';

    public bool $showAvailability = false;

    private function initialize(): void
    {
        abort_unless(Auth::check(), 403);
        ServiceAvailability::assertEnabled('demographics-search');
        $this->requestKey = (string) Str::uuid();
        $this->details = array_fill_keys(array_keys(DemographicsSearchInput::FIELDS), '');
    }

    private function submit(SubmitServiceRequest $submission): void
    {
        abort_unless(Auth::check() && Auth::user()->fresh()->is_active, 403);
        $this->showAvailability = false;
        ServiceAvailability::validateSubmission('demographics-search', 'search');
        $input = DemographicsSearchInput::validate($this->details, 'details');
        $this->details = $input;
        $record = $submission->create(Auth::user(), 'demographics-search', 'search', $input, $this->requestKey);
        $this->submittedReference = $record->reference;
        $this->showAvailability = true;
    }

    protected function render(): View
    {
        return view('portal.demographics-search', [
            'price' => ServicePrice::amountFor('demographics-search', 'search'),
            'canSubmit' => ServiceAvailability::canSubmit('demographics-search', 'search'),
            'history' => ServiceRequest::query()->where('user_id', Auth::id())->where('service', 'demographics-search')->latest('id')->limit(20)->get(),
        ]);
    }
}
