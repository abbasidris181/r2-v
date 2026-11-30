<div class="mx-auto max-w-4xl">
    <x-service-availability :available="$canSubmit">
    @include('portal.service-unavailable')
    <a href="{{ route('dashboard') }}" class="mb-6 inline-flex items-center gap-2 text-sm font-medium text-slate-500 transition hover:text-indigo-600">
        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M19 12H5m6-6-6 6 6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
        Back to dashboard
    </a>
    <div class="page-banner mb-7 flex items-center gap-4">
        <span class="flex size-14 shrink-0 items-center justify-center rounded-2xl bg-indigo-100 text-indigo-600">
            @include('portal.service-icon', ['serviceId' => 'delinking', 'iconClass' => 'size-5', 'imageClass' => 'size-12'])
        </span>
        <div>
            <p class="mb-1 text-xs font-semibold uppercase tracking-widest text-indigo-600">NIN services</p>
            <h1>Self-Service</h1>
        </div>
    </div>
    <section aria-labelledby="delinking-form-heading" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl shadow-slate-200/60">
        <div class="border-b border-slate-100 px-6 py-5 sm:px-8">
            <h2 id="delinking-form-heading">Self-Service details</h2>
            <p class="mt-1 text-sm leading-6 text-slate-500">Select the services you need and enter your 11-digit NIN.</p>
        </div>
        @include('portal.service-price', ['price' => $price])
        <p class="px-6 pt-4 text-sm text-slate-500 sm:px-8">The configured price is deducted from your wallet when you submit. Your request will then be reviewed by an administrator.</p>
        <form method="POST" action="{{ route('delinking.submit') }}" class="flex flex-col gap-6 p-6 sm:p-8">@csrf<input type="hidden" name="requestKey" value="{{ $requestKey }}"><noscript><button type="submit" class="button button-secondary" name="_configure" value="1" formnovalidate>Update form</button></noscript>
            <fieldset>
                <legend class="mb-2 text-sm font-medium">Type</legend>
                <p class="mb-3 text-xs text-slate-500">Select one or both services.</p>
                <div class="flex flex-wrap gap-3">
                    @foreach (['delinking' => 'Delinking', 'email_retrieve' => 'Email retrive'] as $key => $label)
                        <label for="self-service-type-{{ $key }}" class="inline-flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 px-4 py-3 text-sm">
                            <input id="self-service-type-{{ $key }}" name="types[]" data-configure @checked(in_array($key, (array) data_get($form, 'types', ''), true)) type="checkbox" value="{{ $key }}" class="size-4 rounded accent-indigo-600">
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
                @error('types') <p role="alert" class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                @error('types.*') <p role="alert" class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
            </fieldset>
            <div>
                <label for="verification-nin" class="mb-2 block text-sm font-medium">NIN number</label>
                <input name="nin" id="verification-nin" type="text" inputmode="numeric" autocomplete="off" placeholder="Enter your 11-digit NIN" required minlength="11" maxlength="11" pattern="[0-9]{11}" aria-describedby="nin-help nin-error" @error('nin') aria-invalid="true" @enderror class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-base placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 font-mono">
                <p id="nin-help" class="mt-2 text-xs text-slate-400">Enter exactly 11 digits.</p>
                @error('nin') <p id="nin-error" role="alert" class="mt-2 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            @if (in_array('delinking', $types, true))
                <div>
                    <label for="self-service-email" class="mb-2 block text-sm font-medium">Email (optional)</label>
                    <input id="self-service-email" name="email" value="{{ data_get($form, 'email', '') }}" placeholder="name@example.com (optional)" type="email" autocomplete="email" maxlength="254" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-base">
                    @error('email') <p role="alert" class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            @endif

            <div class="border-t border-slate-100 pt-6">
                <button type="submit" @disabled(! $canSubmit) class="flex w-full items-center justify-center gap-2 rounded-xl bg-indigo-600 px-6 py-3.5 text-sm font-medium text-white shadow-lg shadow-indigo-500/20 transition hover:bg-indigo-700 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-indigo-500 disabled:cursor-wait disabled:opacity-60 sm:w-auto">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="m12 3 8 4v5c0 4-4 7-8 9-4-2-8-5-8-9V7l8-4Z" stroke-linejoin="round"/><path d="m8 12 3 3 5-6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <span>Submit request</span>
                    
                </button>
            </div>
            @if ($showAvailability)
                <p role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm leading-6 text-emerald-800">Request submitted for admin review. Reference: <span class="break-all font-mono">{{ $submittedReference }}</span>. Wallet charged: ₦{{ \App\Money::format($submittedPriceMinor) }}.</p>
            @endif
        </form>
    </section>

    <section aria-labelledby="delinking-history-heading" class="mt-8 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl shadow-slate-200/60">
        <div class="border-b border-slate-100 px-6 py-5 sm:px-8">
            <h2 id="delinking-history-heading">Self-Service history</h2>
            <p class="mt-1 text-sm leading-6 text-slate-500">Your Self-Service requests and replies.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-4xl text-left text-sm">
                <caption class="sr-only">Self-Service history</caption>
                <thead class="border-b border-slate-100 bg-slate-50 text-sm text-slate-500">
                    <tr>
                        <th scope="col" class="whitespace-nowrap px-6 py-4 font-semibold sm:px-8">Transaction id</th>
                        <th scope="col" class="px-6 py-4 font-semibold">Input</th>
                        <th scope="col" class="px-6 py-4 font-semibold">Status</th>
                        <th scope="col" class="px-6 py-4 font-semibold">Date</th>
                        <th scope="col" class="px-6 py-4 font-semibold">Price</th>
                        <th scope="col" class="px-6 py-4 font-semibold sm:px-8">Reply</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($history as $request)
                        <tr class="border-b border-slate-100"><td class="break-all px-6 py-4 font-mono text-sm">{{ $request->reference }}</td><td class="break-words px-6 py-4 font-mono text-sm">{{ $request->inputSummary() }}</td><td class="px-6 py-4"><span @class(['inline-block rounded-full px-2 py-1 text-xs font-semibold', 'bg-emerald-50 text-emerald-800' => $request->status === 'completed', 'bg-red-50 text-red-700' => $request->status === 'rejected', 'bg-amber-50 text-amber-800' => in_array($request->status, ['pending', 'in_progress'], true)])>{{ $request->statusLabel() }}</span></td><td class="px-6 py-4 text-xs text-slate-500">{{ $request->created_at->format('d M Y H:i') }}</td><td class="px-6 py-4 tabular-nums">{{ $request->quoted_price === null ? 'Not set' : '₦'.\App\Money::format($request->quoted_price) }}</td><td class="whitespace-pre-line break-words px-6 py-4">{{ $request->reply ?: 'Awaiting admin reply' }}</td></tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center sm:px-8">
                            <p class="font-medium text-slate-600">No Self-Service requests yet</p>
                            <p class="mt-2 text-xs leading-5 text-slate-400">Your Self-Service requests and replies will appear here after a request is submitted.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
    </x-service-availability>
</div>
