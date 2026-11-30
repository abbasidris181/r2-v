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

class NinValidationController extends ServicePageController
{
    public function show(Request $request): View
    {
        $this->initialize();
        $this->readInput($request->old(), ['nin']);
        $this->restoreFeedback($request);

        return $this->page($request);
    }

    public function handleSubmit(Request $request): RedirectResponse|View
    {
        $this->initialize();
        $this->readInput($request->all(), ['nin', 'requestKey']);
        $this->submit(app(SubmitServiceRequest::class));

        return $this->finish($request, 'validations', []);
    }

    public string $nin = '';

    public bool $showAvailability = false;

    public string $requestKey = '';

    public string $submittedReference = '';

    public int $submittedCount = 0;

    public int $submittedPriceMinor = 0;

    private function initialize(): void
    {
        abort_unless(Auth::check(), 403);
        ServiceAvailability::assertEnabled('validations');
        $this->requestKey = (string) Str::uuid();
    }

    private function submit(SubmitServiceRequest $submission): void
    {
        abort_unless(Auth::check(), 403);
        $this->showAvailability = false;
        ServiceAvailability::validateSubmission('validations', 'nin');

        $this->validate(['requestKey' => ['required', 'uuid'], 'nin' => ['required', 'string', 'max:2000']]);
        $ids = BulkIdentifiers::parse($this->nin, 'nin', '/\A[0-9]{11}\z/');

        [$this->submittedReference, $this->submittedPriceMinor] = DB::transaction(function () use ($ids, $submission): array {
            $total = 0;
            foreach ($ids as $index => $nin) {
                $key = $index === 0 ? $this->requestKey : Uuid::uuid5($this->requestKey, 'validations:'.$index)->toString();
                $record = $submission->create(Auth::user(), 'validations', 'nin', ['nin' => $nin], $key);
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
        return view('portal.nin-validation', ['canSubmit' => ServiceAvailability::canSubmit('validations', 'nin'), 'history' => ServiceRequest::query()->where('user_id', Auth::id())->where('service', 'validations')->latest('id')->limit(20)->get(), 'price' => ServicePrice::amountFor('validations', 'nin')]);
    }
}
