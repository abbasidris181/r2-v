<?php

namespace App\Http\Controllers\Services;

use App\Http\Controllers\ServicePageController;
use App\Models\ServicePrice;
use App\Models\ServiceRequest;
use App\ServiceAvailability;
use App\SubmitServiceRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class BvnRetrievalController extends ServicePageController
{
    public function show(Request $request): View
    {
        $this->initialize();
        $this->readInput($request->query(), ['method']);
        $this->readInput($request->old(), ['method', 'phone', 'fullName', 'agentCode', 'ticketId', 'bmsTicket']);
        $this->restoreFeedback($request);

        return $this->page($request);
    }

    public function handleSubmit(Request $request): RedirectResponse|View
    {
        $this->initialize();
        $this->readInput($request->all(), ['method', 'phone', 'fullName', 'agentCode', 'ticketId', 'bmsTicket', 'screenshotProof', 'requestKey']);
        if ($request->boolean('_configure')) {
            return $this->page($request);
        }
        $this->submit(app(SubmitServiceRequest::class));

        return $this->finish($request, 'bvn.retrieval', []);
    }

    public string $method = 'phone';

    public string $phone = '';

    public string $fullName = '';

    public string $agentCode = '';

    public string $ticketId = '';

    public string $bmsTicket = '';

    public ?UploadedFile $screenshotProof = null;

    public bool $showAvailability = false;

    public string $requestKey = '';

    public string $submittedReference = '';

    public int $submittedPriceMinor = 0;

    private function initialize(): void
    {
        abort_unless(Auth::check(), 403);
        ServiceAvailability::assertEnabled('bvn-retrieval');
        $this->requestKey = (string) Str::uuid();
    }

    private function submit(SubmitServiceRequest $submission): void
    {
        abort_unless(Auth::check(), 403);
        $this->showAvailability = false;
        ServiceAvailability::validateSubmission('bvn-retrieval', $this->method);

        $this->phone = preg_replace('/[\s()-]+/', '', trim($this->phone));
        $this->fullName = trim($this->fullName);
        $this->agentCode = trim($this->agentCode);
        $this->ticketId = trim($this->ticketId);
        $this->bmsTicket = trim($this->bmsTicket);

        $methodRules = match ($this->method) {
            'phone' => [
                'phone' => ['required', 'string', 'regex:/\A(?:0[1-9][0-9]{9}|(?:\+?234)?[1-9][0-9]{9})\z/'],
                'fullName' => ['required', 'string', 'max:200'],
            ],
            'crm' => [
                'agentCode' => ['required', 'string', 'max:100'],
                'ticketId' => ['required', 'string', 'max:100'],
                'bmsTicket' => ['required', 'string', 'max:100'],
                'screenshotProof' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            ],
            default => [],
        };

        $this->validate([
            'method' => ['required', 'in:phone,crm'],
            ...$methodRules,
        ], [
            'phone.regex' => 'Enter a valid registered phone number, with or without the +234 prefix.',
            'screenshotProof.required' => 'Upload screenshot proof for your CRM request.',
            'screenshotProof.image' => 'Upload a valid screenshot image.',
            'screenshotProof.mimes' => 'Upload a JPG, PNG, or WebP screenshot.',
            'screenshotProof.max' => 'The screenshot must be 5 MB or smaller.',
        ], [
            'phone' => 'registered phone number',
            'fullName' => 'full name',
            'agentCode' => 'agent code',
            'ticketId' => 'ticket ID',
            'bmsTicket' => 'BMS ticket',
            'screenshotProof' => 'screenshot proof',
        ]);

        $record = $submission->create(Auth::user(), 'bvn-retrieval', $this->method, $this->method === 'phone' ? ['phone' => $this->phone, 'full_name' => $this->fullName] : ['agent_code' => $this->agentCode, 'ticket_id' => $this->ticketId, 'bms_ticket' => $this->bmsTicket], $this->requestKey, $this->method === 'crm' ? $this->screenshotProof : null);
        $this->submittedReference = $record->reference;
        $this->submittedPriceMinor = $record->quoted_price;
        $this->requestKey = (string) Str::uuid();
        $this->showAvailability = true;
    }

    protected function render(): View
    {
        return view('portal.bvn-retrieval', ['canSubmit' => ServiceAvailability::canSubmit('bvn-retrieval', $this->method), 'history' => ServiceRequest::query()->where('user_id', Auth::id())->where('service', 'bvn-retrieval')->latest('id')->limit(20)->get(), 'price' => ServicePrice::amountFor('bvn-retrieval', $this->method)]);
    }
}
