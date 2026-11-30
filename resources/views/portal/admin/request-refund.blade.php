@if ($request->walletTransaction?->refund)
    <p class="text-sm font-semibold text-emerald-700">Refunded ₦{{ \App\Money::format($request->walletTransaction->refund->amount) }}</p>
    <p class="mt-1 break-all font-mono text-xs text-slate-500">{{ $request->walletTransaction->refund->reference }}</p>
@else
    @can('requests.refund')
        @if ($request->walletTransaction?->amount > 0)
            <form method="POST" action="{{ route('admin.requests.refund', [$request->id]) }}" class="inline">@csrf<button type="submit" class="rounded-xl border border-red-200 bg-red-50 px-3 py-2 text-sm font-medium text-red-700 hover:bg-red-100 disabled:opacity-50">Refund ₦{{ \App\Money::format($request->walletTransaction->amount) }}</button></form>
        @else
            <span class="text-xs text-slate-500">No refundable payment</span>
        @endif
    @endcan
@endif
