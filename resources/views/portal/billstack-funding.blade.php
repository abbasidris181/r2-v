<div class="mt-4 grid gap-4">
    @if ((float) $walletFundingFeePercent > 0)
        <p class="muted">A {{ $walletFundingFeePercent }}% funding fee is deducted from each deposit before it reaches your wallet.</p>
    @endif
    @if (session('billstack_status'))
        <p role="status" class="text-sm text-emerald-700">{{ session('billstack_status') }}</p>
    @endif
    @php($fundingErrorFields = ['funding', 'idType', 'idNumber', 'phone', 'firstName', 'lastName', 'email'])
    @if ($errors->hasAny($fundingErrorFields))
        <ul class="field-error" role="alert">
            @foreach ($fundingErrorFields as $field)
                @foreach ($errors->get($field) as $message)
                    <li>{{ $message }}</li>
                @endforeach
            @endforeach
        </ul>
    @endif
    @foreach (\App\Models\BillstackAccount::BANKS as $bank => $label)
        @php($account = $billstackAccounts->get($bank))
        @if ($account?->account_number)
            <x-bank-account-card :bank-name="$label" :account-number="$account->account_number" :account-name="$account->account_name" />
        @elseif ($billstackAvailable)
            <form method="POST" action="{{ route('wallet.billstack.reserve', $bank) }}" class="grid gap-3 rounded-2xl border border-border p-4">
                @csrf
                <h3>{{ $label }}</h3>
                @if ($bank === 'PALMPAY')
                    <p class="muted">PalmPay uses the NIN saved when you signed up.</p>
                @endif
                <button type="submit" class="button button-primary">{{ $account?->generation_attempted ? 'Check or create' : 'Create' }} {{ $label }} account</button>
            </form>
        @endif
    @endforeach
    @if (! $billstackAvailable)
        <p class="muted">New wallet funding accounts are currently unavailable.</p>
    @endif
</div>
