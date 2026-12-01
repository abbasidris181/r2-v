<?php

namespace App\Http\Controllers\Services;

use App\Http\Controllers\ServicePageController;
use App\Models\NinVerificationRecord;
use App\Models\ServicePrice;
use App\Models\ServiceRequest;
use App\NinVerificationService;
use App\ServiceAvailability;
use App\SubmitServiceRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class NinVerificationController extends ServicePageController
{
    public function show(Request $request): View
    {
        $this->initialize($request->route('version', 'v1'));
        $this->readInput($request->query(), ['method']);
        $this->readInput($request->old(), ['method', 'nin', 'phone', 'first_name', 'surname', 'middle_name', 'dob', 'gender', 'consent']);
        $this->restoreFeedback($request);

        return $this->page($request);
    }

    public function handleVerify(Request $request): RedirectResponse|View
    {
        $this->initialize($request->route('version', 'v1'));
        $this->readInput($request->all(), ['method', 'nin', 'phone', 'first_name', 'surname', 'middle_name', 'dob', 'gender', 'requestKey']);
        $this->readCheckboxes($request->all(), ['consent']);
        if ($request->boolean('_configure')) {
            return $this->page($request);
        }
        $this->verify(app(NinVerificationService::class), app(SubmitServiceRequest::class));

        return $this->finish($request, 'nin.'.$this->version, []);
    }

    public string $version = 'v1';

    public string $method = 'nin';

    public string $nin = '';

    public string $phone = '';

    public string $first_name = '';

    public string $surname = '';

    public string $middle_name = '';

    public string $dob = '';

    public string $gender = '';

    public bool $consent = false;

    public bool $showAvailability = false;

    public string $requestKey = '';

    public string $submittedReference = '';

    private function initialize(string $version = 'v1'): void
    {
        abort_unless(Auth::check(), 403);
        abort_unless(in_array($version, ['v1', 'v2'], true), 404);

        $this->version = $version;
        $this->requestKey = (string) Str::uuid();
        ServiceAvailability::assertEnabled('nin-'.$this->version);
    }

    private function verify(NinVerificationService $provider, SubmitServiceRequest $submission): void
    {
        abort_unless(Auth::check(), 403);
        $this->showAvailability = false;
        ServiceAvailability::validateSubmission('nin-'.$this->version, $this->method);

        $this->showAvailability = false;
        $this->nin = trim($this->nin);
        $this->phone = preg_replace('/[\s()-]+/', '', trim($this->phone));
        $this->first_name = trim($this->first_name);
        $this->surname = trim($this->surname);
        $this->middle_name = trim($this->middle_name);

        $methodRules = match ($this->method) {
            'nin' => ['nin' => ['required', 'string', 'regex:/^[0-9]{11}$/']],
            'phone' => ['phone' => ['required', 'string', 'regex:/^(?:0[1-9][0-9]{9}|(?:\+?234)?[1-9][0-9]{9})$/']],
            'demographics' => [
                'first_name' => ['required', 'string', 'max:100'],
                'surname' => ['required', 'string', 'max:100'],
                'middle_name' => ['nullable', 'string', 'max:100'],
                'dob' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
                'gender' => ['required', 'in:male,female'],
            ],
            default => [],
        };

        $this->validate([
            'consent' => ['accepted'],
            'method' => ['required', 'in:nin,phone,demographics'],
            ...$methodRules,
        ], [
            'consent.accepted' => 'Please give your consent before continuing with verification.',
            'nin.regex' => 'Enter an 11-digit NIN number.',
            'phone.regex' => 'Enter a valid phone number, with or without the +234 prefix.',
        ], [
            'nin' => 'NIN',
            'dob' => 'date of birth',
        ]);

        if (in_array($this->method, ['nin', 'phone'], true)) {
            $record = $provider->verify(Auth::user(), $this->method === 'phone' ? $this->phone : $this->nin, $this->requestKey, $this->method, $this->version);
            if ($record->status === 'successful') {
                $this->toast('success', 'Verification successful.');
                $this->redirectRoute('nin.'.$this->version.'.result', ['verification' => $record->reference]);
            } elseif ($record->status === 'charged_error') {
                $this->requestKey = (string) Str::uuid();
                $this->addError('verification', 'The provider returned a verification error. The verification fee has been charged according to this service’s pricing policy.');
            } elseif ($record->status === 'failed') {
                $this->requestKey = (string) Str::uuid();
                $this->addError('verification', 'Verification could not be completed. Any verification charge has been returned to your wallet. '.$record->field('error'));
            } else {
                $message = 'This verification is still processing. Check your history before trying again.';
                $this->toast('pending', $message);
                $this->addError('verification', $message);
            }

            return;
        }

        $record = $submission->create(Auth::user(), 'nin-'.$this->version, 'demographics', [
            'first_name' => $this->first_name, 'surname' => $this->surname, 'middle_name' => $this->middle_name,
            'dob' => $this->dob, 'gender' => $this->gender,
        ], $this->requestKey);
        $this->submittedReference = $record->reference;
        $this->showAvailability = true;
    }

    protected function render(): View
    {
        return view('portal.nin-verification', ['canSubmit' => ServiceAvailability::canSubmit('nin-'.$this->version, $this->method),
            'manualHistory' => ServiceRequest::query()->where('user_id', Auth::id())->where('service', 'nin-'.$this->version)->latest('id')->limit(20)->get(),
            'price' => ServicePrice::amountFor('nin-'.$this->version, $this->method),
            'chargeErrors' => (bool) ServicePrice::query()->where('service', 'nin-'.$this->version)->where('method', $this->method)->value('charge_errors'),
            'history' => NinVerificationRecord::query()->where('user_id', Auth::id())->where('version', $this->version)->latest('id')->limit(5)->get(),
        ]);
    }
}
