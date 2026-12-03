<div class="mx-auto max-w-6xl">
    <x-service-availability :available="$canSubmit">
    @include('portal.service-unavailable')
    <x-service-heading :service-id="$service">{{ $serviceName }}</x-service-heading>
    <section aria-labelledby="ipe-form-heading" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl shadow-slate-200/60">
        <div class="border-b border-slate-100 px-6 py-5 sm:px-8">
            <h2 id="ipe-form-heading">Request details</h2>
            <p class="mt-1 text-sm leading-6 text-slate-500">{{ $service === 'ipe-clearing' ? 'Enter one or more 15-character tracking IDs.' : 'Enter your 15-character tracking ID to submit a request.' }}</p>
        </div>
        @include('portal.service-price', ['price' => $price])
        <p class="px-6 pt-4 text-sm text-slate-500 sm:px-8">Your wallet is charged for each tracking ID submitted for admin review.</p>
        <form method="POST" action="{{ route(($service === 'mod-ipe' ? 'ipe.mod.submit' : 'ipe.clearing.submit')) }}" class="flex flex-col gap-6 p-6 sm:p-8">@csrf<input type="hidden" name="requestKey" value="{{ $requestKey }}">
            <div>
                @php($trackingError = $errors->first('trackingId') ?: $errors->first('trackingId.*'))
                @if ($service === 'ipe-clearing')
                    <label for="ipe-tracking-id" class="mb-2 block text-sm font-medium">Tracking IDs</label>
                    <textarea name="trackingId" id="ipe-tracking-id" rows="4" maxlength="2000" autocomplete="off" placeholder="ABC123DEF456GH7&#10;XYZ987UVW654ST3" required aria-describedby="tracking-id-help{{ $trackingError ? ' tracking-id-error' : '' }}" @if ($trackingError) aria-invalid="true" @endif class="field-input font-mono">{{ $trackingId }}</textarea>
                    <p id="tracking-id-help" class="mt-2 text-xs text-slate-500">Enter up to {{ \App\BulkIdentifiers::LIMIT }} tracking IDs, one per line. Each ID must contain exactly 15 letters or digits.</p>
                @else
                    <label for="ipe-tracking-id" class="mb-2 block text-sm font-medium">Tracking ID</label>
                    <input name="trackingId" value="{{ data_get($form, 'trackingId', '') }}" id="ipe-tracking-id" type="text" autocomplete="off" placeholder="e.g. ABC123DEF456GH7" required minlength="15" maxlength="15" pattern="[A-Za-z0-9]{15}" aria-describedby="tracking-id-help tracking-id-error" @error('trackingId') aria-invalid="true" @enderror class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-base placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 font-mono">
                    <p id="tracking-id-help" class="mt-2 text-xs text-slate-400">Enter exactly 15 letters or digits. Spaces and symbols are not accepted.</p>
                @endif
                @if ($trackingError)
                    <p id="tracking-id-error" role="alert" class="mt-2 text-xs text-red-600">{{ $trackingError }}</p>
                @endif
            </div>

            <div class="border-t border-slate-100 pt-6">
                <button type="submit" @disabled(! $canSubmit) class="flex w-full items-center justify-center gap-2 rounded-xl bg-indigo-600 px-6 py-3.5 text-sm font-medium text-white shadow-lg shadow-indigo-500/20 transition hover:bg-indigo-700 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-indigo-500 disabled:cursor-wait disabled:opacity-60 sm:w-auto">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="m12 3 8 4v5c0 4-4 7-8 9-4-2-8-5-8-9V7l8-4Z" stroke-linejoin="round"/><path d="m8 12 3 3 5-6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <span>Submit request</span>
                    
                </button>
            </div>
            @if ($showAvailability)
                <p role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm leading-6 text-emerald-800">{{ $submittedCount }} {{ Str::plural('request', $submittedCount) }} submitted for admin review. @if ($submittedCount === 1) Reference: <span class="break-all font-mono">{{ $submittedReference }}</span>. @endif Wallet charged: ₦{{ \App\Money::format($submittedPriceMinor) }}.</p>
            @endif
        </form>
    </section>
    <section aria-labelledby="ipe-history-heading" class="mt-8 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl shadow-slate-200/60">
        <div class="border-b border-slate-100 px-6 py-5 sm:px-8">
            <h2 id="ipe-history-heading">Request history</h2>
            <p class="mt-1 text-sm leading-6 text-slate-500">Your {{ $serviceName }} transactions and replies.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-5xl table-fixed text-left text-sm">
                <caption class="sr-only">{{ $serviceName }} request history</caption>
                <colgroup>
                    <col class="w-[14%]">
                    <col class="w-[16%]">
                    <col class="w-[10%]">
                    <col class="w-[12%]">
                    <col class="w-[8%]">
                    <col class="w-[40%]">
                </colgroup>
                <thead class="border-b border-slate-100 bg-slate-50 text-sm text-slate-500">
                    <tr>
                        <th scope="col" class="px-6 py-4 font-semibold">Transaction id</th>
                        <th scope="col" class="px-6 py-4 font-semibold">Tracking id</th>
                        <th scope="col" class="px-6 py-4 font-semibold">Status</th>
                        <th scope="col" class="px-6 py-4 font-semibold">Date</th>
                        <th scope="col" class="px-6 py-4 font-semibold">Price</th>
                        <th scope="col" class="px-6 py-4 font-semibold">Reply</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($history as $request)
                        <tr class="border-b border-slate-100"><td class="break-all px-6 py-4 font-mono text-sm">{{ $request->reference }}</td><td class="break-words px-6 py-4 font-mono text-sm">{{ $request->inputSummary() }}</td><td class="px-6 py-4"><span @class(['inline-block rounded-full px-2 py-1 text-xs font-semibold', 'bg-emerald-50 text-emerald-800' => $request->status === 'completed', 'bg-red-50 text-red-700' => $request->status === 'rejected', 'bg-amber-50 text-amber-800' => in_array($request->status, ['pending', 'in_progress'], true)])>{{ $request->statusLabel() }}</span></td><td class="px-6 py-4 text-xs text-slate-500">{{ $request->created_at->format('d M Y H:i') }}</td><td class="px-6 py-4 tabular-nums">{{ $request->quoted_price === null ? 'Not set' : '₦'.\App\Money::format($request->quoted_price) }}</td><td class="whitespace-pre-line break-words px-6 py-4">{{ $request->reply ?: 'Awaiting admin reply' }}</td></tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center">
                            <p class="font-medium text-slate-600">No requests yet</p>
                            <p class="mt-2 text-xs leading-5 text-slate-400">Your {{ $serviceName }} transactions and replies will appear here after a request is submitted.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
    </x-service-availability>
</div>
