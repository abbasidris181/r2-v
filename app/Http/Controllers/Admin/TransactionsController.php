<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\ServicePageController;
use App\InstantIpeService;
use App\Models\InstantIpeRequest;
use App\Models\WalletTransaction;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class TransactionsController extends ServicePageController
{
    public function show(Request $request): View
    {
        $this->initialize($request->route('transactionGroup') ?? 'all');
        if ($request->filled('edit')) {
            $this->editReply($request->integer('edit'));
        }
        $this->readInput($request->old(), ['reply']);
        $this->restoreFeedback($request);

        return $this->page($request);
    }

    public function handleSaveReply(Request $request): RedirectResponse|View
    {
        $this->initialize($request->route('transactionGroup') ?? 'all');
        $this->readInput($request->all(), ['reply']);
        $this->replyRequestId = (int) $request->route('entry');
        $this->saveReply(app(InstantIpeService::class));

        return $this->finish($request, 'admin.transactions', ['transactionGroup' => $this->transactionGroup]);
    }

    public function handleRefund(Request $request): RedirectResponse|View
    {
        $this->initialize($request->route('transactionGroup') ?? 'all');
        $this->refund((int) $request->route('entry'), app(InstantIpeService::class));

        return $this->finish($request, 'admin.transactions', ['transactionGroup' => $this->transactionGroup]);
    }

    public function handleComplete(Request $request): RedirectResponse|View
    {
        $this->initialize($request->route('transactionGroup') ?? 'all');
        $this->complete((int) $request->route('entry'), app(InstantIpeService::class));

        return $this->finish($request, 'admin.transactions', ['transactionGroup' => $this->transactionGroup]);
    }

    public const GROUPS = ['all' => 'All transactions', 'instant-ipe' => 'Instant IPE transactions', 'nin' => 'NIN transactions', 'bvn' => 'BVN transactions'];

    public string $transactionGroup = 'all';

    public ?int $replyRequestId = null;

    public string $reply = '';

    private function initialize(string $transactionGroup = 'all'): void
    {
        abort_unless(array_key_exists($transactionGroup, self::GROUPS), 404);
        $this->transactionGroup = $transactionGroup;
    }

    public function editReply(int $requestId): void
    {
        Gate::authorize('requests.manage');
        $record = $this->actionRequest($requestId);
        $this->replyRequestId = $record->id;
        $this->reply = $record->reply ?? '';
    }

    public function cancelReply(): void
    {
        $this->reset('replyRequestId', 'reply');
    }

    private function saveReply(InstantIpeService $service): void
    {
        Gate::authorize('requests.manage');
        abort_if($this->replyRequestId === null, 404);
        $record = $this->actionRequest($this->replyRequestId);
        $service->replyToRequest(Auth::user(), $record->id, $this->reply);
        $this->cancelReply();
        session()->flash('status', 'Reply saved. The user can see it in their Instant IPE history and batch report.');
    }

    private function refund(int $requestId, InstantIpeService $service): void
    {
        Gate::authorize('requests.refund');
        $record = $this->actionRequest($requestId);
        $service->refundRequest(Auth::user(), $record->id);
        session()->flash('status', 'The original charge has been refunded to the user wallet.');
    }

    private function complete(int $requestId, InstantIpeService $service): void
    {
        Gate::authorize('requests.manage');
        $record = $this->actionRequest($requestId);
        $service->completeRequest(Auth::user(), $record->id);
        session()->flash('status', 'Request completed. Automatic status checks have stopped.');
    }

    private function actionRequest(int $requestId): InstantIpeRequest
    {
        abort_unless($this->transactionGroup === 'instant-ipe', 404);

        return InstantIpeRequest::query()->whereHas('walletTransaction', fn (Builder $query): Builder => $query->where('type', 'service_debit')->where('status', 'completed'))->findOrFail($requestId);
    }

    protected function render(): View
    {
        $transactions = WalletTransaction::query()->with(Gate::allows('users.contact') ? 'user:id,name,email' : 'user:id,name');
        if ($this->transactionGroup === 'instant-ipe') {
            $transactions->with(['instantIpeRequest.submission:id,batch_id', 'refund']);
        }
        $prefix = match ($this->transactionGroup) {
            'instant-ipe' => 'Instant IPE', 'nin' => 'NIN', 'bvn' => 'BVN', default => null,
        };
        if ($prefix !== null) {
            $transactions->where('service', 'like', $prefix.'%');
        }

        return view('portal.admin.transactions', ['title' => self::GROUPS[$this->transactionGroup], 'transactions' => $transactions->latest('id')->paginate(20)->withQueryString()]);
    }
}
