<?php

namespace App\Http\Controllers\Services;

use App\Http\Controllers\ServicePageController;
use App\Models\ServiceRequest;
use App\ServiceAvailability;
use App\SubmitServiceRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class DelinkingController extends ServicePageController
{
    public function show(Request $request): View
    {
        $this->initialize();
        $this->readInput($request->old(), ['types', 'email', 'nin']);
        $this->restoreFeedback($request);

        return $this->page($request);
    }

    public function handleSubmit(Request $request): RedirectResponse|View
    {
        $this->initialize();
        $this->readInput($request->all() + ['types' => []], ['types', 'email', 'nin', 'requestKey']);
        if ($request->boolean('_configure')) {
            return $this->page($request);
        }
        $this->submit(app(SubmitServiceRequest::class));

        return $this->finish($request, 'delinking', []);
    }

    public string $nin = '';

    /** @var list<string> */
    public array $types = ['delinking'];

    public string $email = '';

    public bool $showAvailability = false;

    public string $requestKey = '';

    public string $submittedReference = '';

    public int $submittedPriceMinor = 0;

    private function initialize(): void
    {
        abort_unless(Auth::check(), 403);
        ServiceAvailability::assertEnabled('delinking');
        $this->requestKey = (string) Str::uuid();
    }

    private function submit(SubmitServiceRequest $submission): void
    {
        abort_unless(Auth::check(), 403);
        $this->showAvailability = false;
        ServiceAvailability::validateSubmission('delinking');

        $this->nin = trim($this->nin);
        $this->email = trim($this->email);

        $this->validate([
            'nin' => ['required', 'string', 'regex:/\A[0-9]{11}\z/'],
            'types' => ['required', 'array', 'list', 'min:1', 'max:2'],
            'types.*' => ['required', 'string', 'distinct', 'in:delinking,email_retrieve'],
            'email' => ['nullable', 'email:rfc', 'max:254'],
        ], [
            'nin.required' => 'Enter your 11-digit NIN number.',
            'nin.regex' => 'Enter an 11-digit NIN number.',
        ], [
            'nin' => 'NIN',
        ]);

        $selectedTypes = [];
        foreach (['delinking' => 'Delinking', 'email_retrieve' => 'Email retrive'] as $key => $label) {
            if (in_array($key, $this->types, true)) {
                $selectedTypes[] = $label;
            }
        }
        $input = ['nin' => $this->nin, 'types' => implode(', ', $selectedTypes)];
        if (in_array('delinking', $this->types, true) && $this->email !== '') {
            $input['email'] = $this->email;
        }
        $record = $submission->create(Auth::user(), 'delinking', 'nin', $input, $this->requestKey);
        $this->submittedReference = $record->reference;
        $this->submittedPriceMinor = $record->quoted_price;
        $this->requestKey = (string) Str::uuid();
        $this->showAvailability = true;
    }

    protected function render(): View
    {
        return view('portal.delinking', ['canSubmit' => ServiceAvailability::canSubmit('delinking', array_values(array_intersect_key(['delinking' => 'nin', 'email_retrieve' => 'email_retrieve'], array_flip($this->types)))), 'history' => ServiceRequest::query()->where('user_id', Auth::id())->where('service', 'delinking')->latest('id')->limit(20)->get(), 'price' => SubmitServiceRequest::priceFor('delinking', 'nin', ['types' => implode(', ', array_values(array_intersect_key(['delinking' => 'Delinking', 'email_retrieve' => 'Email retrive'], array_flip($this->types))))])]);
    }
}
