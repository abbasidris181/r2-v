<div class="mx-auto max-w-4xl">
    <div class="page-banner mb-7">
        <p class="mb-1 text-xs font-semibold uppercase tracking-widest">Support</p>
        <h1>Complains</h1>
    </div>
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <form method="POST" action="{{ route('complaints.submit') }}" class="flex flex-col gap-6">@csrf<input type="hidden" name="requestKey" value="{{ $requestKey }}">
            <fieldset>
                <legend class="mb-2 text-sm font-medium">Type</legend>
                <p class="mb-3 text-xs text-slate-500">Select the services your complaint is about, or choose Other.</p>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    @foreach ($options as $key => $label)
                        <label for="complaint-type-{{ $loop->index }}" class="inline-flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 px-4 py-3 text-sm">
                            <input id="complaint-type-{{ $loop->index }}" name="types[]" @checked(in_array($key, (array) data_get($form, 'types', ''), true)) type="checkbox" value="{{ $key }}" class="size-4 rounded accent-indigo-600">
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
                @error('types') <p role="alert" class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                @error('types.*') <p role="alert" class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
            </fieldset>
            <div>
                <label for="complaint-message" class="mb-2 block text-sm font-medium">Complain</label>
                <textarea id="complaint-message" name="complaint" rows="6" maxlength="5000" required placeholder="Describe your complaint" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-base">{{ data_get($form, 'complaint', '') }}</textarea>
                @error('complaint') <p role="alert" class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <button type="submit" class="rounded-xl bg-indigo-600 px-6 py-3 text-sm font-medium text-white hover:bg-indigo-700 disabled:opacity-50 sm:self-start">Submit complaint</button>
            @if ($submittedReference !== '')
                <p role="status" class="rounded-xl bg-emerald-50 p-4 text-sm text-emerald-800">Complaint submitted successfully. Reference: <span class="break-all font-mono">{{ $submittedReference }}</span>.</p>
            @endif
        </form>
    </section>
    <section aria-labelledby="complaint-history-heading" class="mt-8 rounded-2xl border border-slate-200 bg-white p-6 sm:p-8">
        <h2 id="complaint-history-heading">Your complaints</h2>
        <div class="mt-5 flex flex-col gap-5">
            @forelse ($history as $request)
                <article class="rounded-xl border border-slate-200 p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="break-all font-mono text-xs">{{ $request->reference }}</p>
                        <span class="text-xs font-semibold text-indigo-600">{{ $request->statusLabel() }}</span>
                    </div>
                    <p class="mt-2 break-words text-sm font-semibold">{{ $request->payload['types'] }}</p>
                    <p class="mt-3 whitespace-pre-wrap break-words text-sm">{{ $request->payload['complaint'] }}</p>
                    <p class="mt-4 text-xs text-slate-500">{{ $request->created_at->format('d M Y, H:i') }}</p>
                    <div class="mt-4 border-t border-slate-100 pt-3">
                        <h3 class="text-sm font-medium">Admin reply</h3>
                        <p class="mt-2 whitespace-pre-wrap break-words text-sm">{{ $request->reply ?: 'Awaiting admin reply' }}</p>
                    </div>
                </article>
            @empty
                <p class="text-sm text-slate-500">No complaints yet.</p>
            @endforelse
        </div>
    </section>
</div>
