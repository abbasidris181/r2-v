<div class="mx-auto max-w-6xl">
    <x-service-availability :available="$canSubmit">
    @include('portal.service-unavailable')
    <a href="{{ route('dashboard') }}" class="mb-6 inline-flex items-center gap-2 text-sm font-medium text-slate-500 transition hover:text-indigo-600">
        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M19 12H5m6-6-6 6 6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
        Back to dashboard
    </a>
    <div class="page-banner mb-7 flex items-center gap-4">
        <span class="flex size-14 shrink-0 items-center justify-center rounded-2xl bg-indigo-100 text-indigo-600">
            @include('portal.service-icon', ['serviceId' => 'bvn retrival', 'iconClass' => 'size-5', 'imageClass' => 'size-12'])
        </span>
        <div>
            <p class="mb-1 text-xs font-semibold uppercase tracking-widest text-indigo-600">BVN services</p>
            <h1>BVN retrieval</h1>
        </div>
    </div>
    <section aria-labelledby="retrieval-form-heading" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl shadow-slate-200/60">
        <div class="border-b border-slate-100 px-6 py-5 sm:px-8">
            <h2 id="retrieval-form-heading">Retrieval details</h2>
            <p class="mt-1 text-sm leading-6 text-slate-500">Choose Phone or CRM, then enter the details for your retrieval request.</p>
        </div>
        @include('portal.service-price', ['price' => $price])
        <p class="px-6 pt-4 text-sm text-slate-500 sm:px-8">The configured price is deducted from your wallet when you submit. Your request will then be reviewed by an administrator.</p>
        <form method="POST" action="{{ route('bvn.retrieval.submit') }}" class="flex flex-col gap-6 p-6 sm:p-8" enctype="multipart/form-data">@csrf<input type="hidden" name="requestKey" value="{{ $requestKey }}"><noscript><button type="submit" class="button button-secondary" name="_configure" value="1" formnovalidate>Update form</button></noscript>
            <div>
                <label for="retrieval-method" class="mb-2 block text-sm font-medium">Retrieval option</label>
                <select name="method" data-configure id="retrieval-method" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-base placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                    <option value="phone" @selected((string) data_get($form, 'method', '') === (string) ('phone'))>Phone</option>
                    <option value="crm" @selected((string) data_get($form, 'method', '') === (string) ('crm'))>CRM</option>
                </select>
                @error('method') <p role="alert" class="mt-2 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            @if ($method === 'phone')
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <label for="retrieval-phone" class="mb-2 block text-sm font-medium">Registered phone number</label>
                        <input name="phone" value="{{ data_get($form, 'phone', '') }}" id="retrieval-phone" type="tel" autocomplete="tel" placeholder="08012345678 or +2348012345678" required maxlength="25" aria-describedby="phone-error" @error('phone') aria-invalid="true" @enderror class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-base placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                        @error('phone') <p id="phone-error" role="alert" class="mt-2 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="retrieval-fullName" class="mb-2 block text-sm font-medium">Full name (as on record)</label>
                        <input name="fullName" value="{{ data_get($form, 'fullName', '') }}" id="retrieval-fullName" type="text" autocomplete="name" placeholder="Enter your full name as on record" required maxlength="200" aria-describedby="fullName-error" @error('fullName') aria-invalid="true" @enderror class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-base placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                        @error('fullName') <p id="fullName-error" role="alert" class="mt-2 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            @elseif ($method === 'crm')
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <label for="retrieval-agentCode" class="mb-2 block text-sm font-medium">Agent Code</label>
                        <input name="agentCode" value="{{ data_get($form, 'agentCode', '') }}" placeholder="Enter your agent code" id="retrieval-agentCode" type="text" autocomplete="off" required maxlength="100" aria-describedby="agentCode-error" @error('agentCode') aria-invalid="true" @enderror class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-base placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 font-mono">
                        @error('agentCode') <p id="agentCode-error" role="alert" class="mt-2 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="retrieval-ticketId" class="mb-2 block text-sm font-medium">Ticket ID</label>
                        <input name="ticketId" value="{{ data_get($form, 'ticketId', '') }}" placeholder="Enter your ticket ID" id="retrieval-ticketId" type="text" autocomplete="off" required maxlength="100" aria-describedby="ticketId-error" @error('ticketId') aria-invalid="true" @enderror class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-base placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 font-mono">
                        @error('ticketId') <p id="ticketId-error" role="alert" class="mt-2 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="retrieval-bmsTicket" class="mb-2 block text-sm font-medium">BMS Ticket</label>
                        <input name="bmsTicket" value="{{ data_get($form, 'bmsTicket', '') }}" placeholder="Enter your BMS ticket" id="retrieval-bmsTicket" type="text" autocomplete="off" required maxlength="100" aria-describedby="bmsTicket-error" @error('bmsTicket') aria-invalid="true" @enderror class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-base placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 font-mono">
                        @error('bmsTicket') <p id="bmsTicket-error" role="alert" class="mt-2 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="retrieval-proof" class="mb-2 block text-sm font-medium">Upload screenshot proof</label>
                        <input name="screenshotProof" id="retrieval-proof" type="file" accept="image/jpeg,image/png,image/webp" required aria-describedby="proof-help proof-error" @error('screenshotProof') aria-invalid="true" @enderror class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-base placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-100 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-indigo-700">
                        <p id="proof-help" class="mt-2 text-xs text-slate-400">JPG, PNG, or WebP. Maximum 5 MB.</p>
                        <p role="status" class="mt-2 text-xs text-indigo-600">Uploading screenshot...</p>
                        @if ($screenshotProof)
                            <p class="mt-2 break-all text-xs text-slate-500">Selected: {{ $screenshotProof->getClientOriginalName() }}</p>
                        @endif
                        @error('screenshotProof') <p id="proof-error" role="alert" class="mt-2 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            @endif
            <div class="border-t border-slate-100 pt-6">
                <button type="submit" @disabled(! $canSubmit) class="flex w-full items-center justify-center gap-2 rounded-xl bg-indigo-600 px-6 py-3.5 text-sm font-medium text-white shadow-lg shadow-indigo-500/20 transition hover:bg-indigo-700 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-indigo-500 disabled:cursor-wait disabled:opacity-60 sm:w-auto">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="m12 3 8 4v5c0 4-4 7-8 9-4-2-8-5-8-9V7l8-4Z" stroke-linejoin="round"/><path d="m8 12 3 3 5-6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <span>Submit request</span>
                    
                </button>
            </div>
            @if ($showAvailability)
                <p role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm leading-6 text-emerald-800">Request submitted. Reference: <span class="break-all font-mono">{{ $submittedReference }}</span>. Wallet charged: ₦{{ \App\Money::format($submittedPriceMinor) }}.</p>
            @endif
        </form>
    </section>
    <section aria-labelledby="retrieval-history-heading" class="mt-8 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl shadow-slate-200/60">
        <div class="border-b border-slate-100 px-6 py-5 sm:px-8">
            <h2 id="retrieval-history-heading">Retrieval history</h2>
            <p class="mt-1 text-sm leading-6 text-slate-500">Your BVN retrieval transactions and reply.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-4xl table-fixed text-left text-sm">
                <caption class="sr-only">BVN retrieval request history</caption>
                <thead class="border-b border-slate-100 bg-slate-50 text-sm text-slate-500">
                    <tr>
                        <th scope="col" class="w-[16%] px-6 py-4 font-semibold">Transaction id</th>
                        <th scope="col" class="w-[12%] px-6 py-4 font-semibold">Date</th>
                        <th scope="col" class="w-[24%] px-6 py-4 font-semibold">Input field</th>
                        <th scope="col" class="w-[24%] px-6 py-4 font-semibold">Reply</th>
                        <th scope="col" class="w-[12%] px-6 py-4 font-semibold">Price</th>
                        <th scope="col" class="w-[12%] px-6 py-4 font-semibold">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($history as $request)
                        <tr class="border-b border-slate-100"><td class="break-all px-6 py-4 font-mono text-sm">{{ $request->reference }}</td><td class="px-6 py-4 text-xs text-slate-500">{{ $request->created_at->format('d M Y H:i') }}</td><td class="break-words px-6 py-4 font-mono text-sm">{{ $request->inputSummary() }}</td><td class="whitespace-pre-line break-words px-6 py-4">{{ $request->reply ?: 'Awaiting admin reply' }}</td><td class="px-6 py-4 tabular-nums">{{ $request->quoted_price === null ? 'Not set' : '₦'.\App\Money::format($request->quoted_price) }}</td><td class="px-6 py-4"><span @class(['inline-block rounded-full px-2 py-1 text-xs font-semibold', 'bg-emerald-50 text-emerald-800' => $request->status === 'completed', 'bg-red-50 text-red-700' => $request->status === 'rejected', 'bg-amber-50 text-amber-800' => in_array($request->status, ['pending', 'in_progress'], true)])>{{ $request->statusLabel() }}</span></td></tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center">
                            <p class="font-medium text-slate-600">No requests yet</p>
                            <p class="mt-2 text-xs leading-5 text-slate-400">BVN retrieval transactions and replies will appear here after a request is submitted.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
    </x-service-availability>
</div>
