<?php

namespace App\Http\Controllers\Services;

use App\BvnLicenseOnboardingInput;
use App\Http\Controllers\ServicePageController;
use App\Models\ServicePrice;
use App\Models\ServiceRequest;
use App\NigeriaLocations;
use App\ServiceAvailability;
use App\SubmitServiceRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class BvnLicenseOnboardingController extends ServicePageController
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
        if ($request->boolean('_configure')) {
            $this->details['lga'] = '';
        }
        if ($request->boolean('_configure')) {
            return $this->page($request);
        }
        $this->submit(app(SubmitServiceRequest::class));

        return $this->finish($request, 'bvn.onboarding', []);
    }

    /** @var array<string, string> */
    public array $details = [];

    public string $requestKey = '';

    public string $submittedReference = '';

    public bool $showAvailability = false;

    private function initialize(): void
    {
        abort_unless(Auth::check(), 403);
        ServiceAvailability::assertEnabled('bvn-license-onboarding');
        $this->requestKey = (string) Str::uuid();
        $this->details = array_fill_keys(array_diff(array_keys(BvnLicenseOnboardingInput::FIELDS), ['region']), '');
    }

    public function region(): string
    {
        return NigeriaLocations::region($this->selectedState());
    }

    private function submit(SubmitServiceRequest $submission): void
    {
        abort_unless(Auth::check() && Auth::user()->fresh()->is_active, 403);
        $this->showAvailability = false;
        ServiceAvailability::validateSubmission('bvn-license-onboarding', 'enrollment');
        $input = BvnLicenseOnboardingInput::validate([
            ...$this->details, 'region' => NigeriaLocations::region($this->selectedState()),
        ], 'details');
        $this->details = array_diff_key($input, ['region' => true]);
        $record = $submission->create(Auth::user(), 'bvn-license-onboarding', 'enrollment', $input, $this->requestKey);
        $this->submittedReference = $record->reference;
        $this->showAvailability = true;
    }

    private function selectedState(): string
    {
        return is_string($this->details['state'] ?? null) ? $this->details['state'] : '';
    }

    protected function render(): View
    {
        return view('portal.bvn-license-onboarding', [
            'selectedState' => $this->selectedState(),
            'fields' => BvnLicenseOnboardingInput::FIELDS,
            'states' => NigeriaLocations::states(),
            'lgas' => NigeriaLocations::lgas($this->selectedState()),
            'price' => ServicePrice::amountFor('bvn-license-onboarding', 'enrollment'),
            'canSubmit' => ServiceAvailability::canSubmit('bvn-license-onboarding', 'enrollment'),
            'history' => ServiceRequest::query()->where('user_id', Auth::id())->where('service', 'bvn-license-onboarding')->latest('id')->limit(20)->get(),
        ]);
    }
}
