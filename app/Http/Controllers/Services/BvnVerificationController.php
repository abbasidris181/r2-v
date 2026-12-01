<?php

namespace App\Http\Controllers\Services;

use App\Http\Controllers\ServicePageController;
use App\Models\BvnVerificationRecord;
use App\Models\ServicePrice;
use App\ServiceAvailability;
use App\VerificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class BvnVerificationController extends ServicePageController
{
    public function show(Request $request): View
    {
        $this->initialize($request->route('version', 'v1'));
        $this->readInput($request->query(), ['method']);
        $this->readInput($request->old(), ['method', 'bvn', 'phone', 'consent']);
        $this->restoreFeedback($request);

        return $this->page($request);
    }

    public function handleVerify(Request $request): RedirectResponse|View
    {
        $this->initialize($request->route('version', 'v1'));
        $this->readInput($request->all(), ['method', 'bvn', 'phone', 'requestKey']);
        $this->readCheckboxes($request->all(), ['consent']);
        if ($request->boolean('_configure')) {
            return $this->page($request);
        }
        $this->verify(app(VerificationService::class));

        return $this->finish($request, $this->version === 'v2' ? 'bvn.v2' : 'bvn.verify', []);
    }

    public string $version = 'v1';

    public string $method = 'bvn';

    public string $bvn = '';

    public string $phone = '';

    public bool $consent = false;

    public bool $showAvailability = false;

    public string $requestKey = '';

    private function initialize(string $version = 'v1'): void
    {
        abort_unless(Auth::check(), 403);
        abort_unless(in_array($version, ['v1', 'v2'], true), 404);
        $this->version = $version;
        ServiceAvailability::assertEnabled($this->service());
        $this->requestKey = (string) Str::uuid();
    }

    private function verify(VerificationService $provider): void
    {
        abort_unless(Auth::check(), 403);
        $this->showAvailability = false;
        $this->validate(['method' => ['required', 'in:bvn,phone']]);
        ServiceAvailability::validateSubmission($this->service(), $this->method);
        $this->bvn = trim($this->bvn);
        $this->phone = trim($this->phone);
        $field = $this->method === 'phone' ? 'phone' : 'bvn';
        $this->validate([
            'consent' => ['accepted'],
            $field => ['required', 'string', $field === 'phone' ? 'regex:/\A0[0-9]{10}\z/' : 'regex:/\A[0-9]{11}\z/'],
        ], [
            'consent.accepted' => 'Please give your consent before continuing with verification.',
            'bvn.required' => 'Enter your 11-digit BVN number.',
            'bvn.regex' => 'Enter an 11-digit BVN number.',
            'phone.required' => 'Enter your 11-digit phone number.',
            'phone.regex' => 'Enter an 11-digit phone number starting with 0.',
        ], ['bvn' => 'BVN']);

        $record = $provider->verify(Auth::user(), $this->{$field}, $this->requestKey, $field === 'phone' ? 'bvn_phone' : 'bvn', $this->version);
        if ($record->status === 'successful') {
            $this->toast('success', 'Verification successful.');
            $this->redirectRoute('bvn.result', ['verification' => $record->reference]);
        } elseif ($record->status === 'failed') {
            $this->requestKey = (string) Str::uuid();
            $hint = $record->field('error');
            $this->addError('verification', 'Verification could not be completed. Any verification charge has been returned to your wallet. '.($hint !== '' ? $hint : 'Please check the '.($field === 'phone' ? 'phone number' : 'BVN').' and try again.'));
        } else {
            $message = 'This verification is still processing. Check your history before trying again.';
            $this->toast('pending', $message);
            $this->addError('verification', $message);
        }
    }

    private function service(): string
    {
        return $this->version === 'v2' ? 'bvn-verification-v2' : 'bvn-verification';
    }

    protected function render(): View
    {
        return view('portal.bvn-verification', [
            'canSubmit' => ServiceAvailability::canSubmit($this->service(), $this->method),
            'price' => ServicePrice::amountFor($this->service(), $this->method),
            'history' => BvnVerificationRecord::query()->where('user_id', Auth::id())->where('version', $this->version)->latest('id')->limit(5)->get(),
        ]);
    }
}
