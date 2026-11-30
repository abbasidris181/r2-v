<div class="mx-auto max-w-4xl">
    <x-service-availability :available="$canSubmit">
    @include('portal.service-unavailable')
    @include('portal.service-price', ['price' => $price])
    <a href="{{ route('dashboard') }}" class="mb-6 inline-flex items-center gap-2 text-sm font-medium text-slate-500 hover:text-indigo-600">Back to dashboard</a>
    <div class="page-banner mb-7 flex items-center gap-4">
        <span class="flex size-14 shrink-0 items-center justify-center rounded-2xl">
            @include('portal.service-icon', ['serviceId' => 'personalization', 'iconClass' => 'size-5', 'imageClass' => 'size-12'])
        </span>
        <div>
            <p class="mb-1 text-xs font-semibold uppercase tracking-widest">NIN services</p>
            <h1>Personalization</h1>
        </div>
    </div>
    <section aria-labelledby="personalization-heading" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <h2 id="personalization-heading" class="mb-5">Submit tracking ID</h2>
        <form method="POST" action="{{ route('personalization.submit') }}" class="flex flex-col gap-5">@csrf
            <div>
                <label for="personalization-tracking" class="mb-2 block text-sm font-medium">Tracking ID</label>
                <textarea id="personalization-tracking" name="trackingId" rows="4" maxlength="2000" autocomplete="off" placeholder="Enter one or more 15-character tracking IDs" required aria-describedby="personalization-tracking-help" class="field-input font-mono">{{ $trackingId }}</textarea>
                <p id="personalization-tracking-help" class="muted">Enter up to 20 tracking IDs. Separate them with spaces, line breaks, commas, or semicolons. The price is per new ID.</p>
                @error('trackingId') <p role="alert" class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                @foreach ($errors->get('trackingId.*') as $messages)<p class="field-error" role="alert">{{ $messages[0] }}</p>@endforeach
            </div>
            <button type="submit" @disabled(! $canSubmit) class="rounded-xl bg-indigo-600 px-6 py-3 text-sm font-medium text-white hover:bg-indigo-700 disabled:opacity-50 sm:self-start">
                <span>Submit</span>
                
            </button>
        </form>
    </section>
    @if ($notice !== '')
        <p role="status" class="mt-5 rounded-xl bg-indigo-50 p-4 text-sm text-indigo-800">{{ $notice }}</p>
    @endif
    @error('personalization') <p role="alert" class="mt-5 rounded-xl bg-amber-50 p-4 text-sm text-amber-800">{{ $message }}</p> @enderror

    @if ($selected !== null)
        <section aria-labelledby="personalization-result-heading" class="mt-7 rounded-2xl border border-slate-200 bg-white p-6 sm:p-8">
            <h2 id="personalization-result-heading">Personalization result</h2>
            <p class="mt-2 break-all font-mono text-sm">{{ $selected->tracking_id }}</p>
            <p class="mt-2 text-sm font-semibold">Status: {{ $selected->statusLabel() }}</p>
            @if ($selected->status === 'successful' && $selected->result !== null)
                @if ($photo = $selected->image('photo'))
                    <img src="{{ $photo }}" alt="Personalization portrait" width="144" height="176" class="mt-5 h-44 w-36 rounded-xl object-cover">
                @else
                    <div class="mt-5 flex h-44 w-36 items-center justify-center rounded-xl bg-slate-100 p-4 text-center text-sm text-slate-500">Photo unavailable</div>
                @endif
                <div class="mt-5 border-t border-slate-100 pt-4">
                    <h3 class="text-sm font-medium">Download slips</h3>
                    @include('slip-download-icons', ['slipRoute' => 'personalization.slip', 'referenceParameter' => 'personalization', 'recordReference' => $selected->reference])
                </div>
                <dl class="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2">
                    @foreach ($selected->details() as $label => $value)
                        <div class="min-w-0">
                            <dt class="text-xs font-semibold text-slate-500">{{ $label }}</dt>
                            <dd class="mt-1 break-words text-sm">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            @elseif ($selected->status === 'failed')
                <p class="mt-4 text-sm text-red-600">The provider marked this personalization request as failed.</p>
            @else
                <p class="mt-4 text-sm text-slate-500">Your result is not ready yet. Check again later.</p>
                <form method="POST" action="{{ route('personalization.check', [$selected->reference]) }}" class="inline">@csrf<button type="submit" class="mt-4 rounded-xl bg-indigo-600 px-5 py-3 text-sm font-medium text-white hover:bg-indigo-700 disabled:opacity-50">Check result</button></form>
            @endif
        </section>
    @endif
    <section aria-labelledby="personalization-history-heading" class="mt-8 overflow-hidden rounded-2xl border border-slate-200 bg-white">
        <h2 id="personalization-history-heading" class="px-6 py-5">Personalization history</h2>
        <div class="overflow-x-auto">
            <table class="w-full min-w-xl text-left text-sm">
                <thead class="bg-slate-50 text-slate-500">
                    <tr><th scope="col" class="px-6 py-4">Tracking ID</th><th scope="col" class="px-6 py-4">Status</th><th scope="col" class="px-6 py-4">Submitted</th><th scope="col" class="px-6 py-4">Action</th></tr>
                </thead>
                <tbody>
                    @forelse ($history as $request)
                        <tr class="border-t border-slate-100">
                            <td class="px-6 py-4 font-mono">{{ $request->tracking_id }}</td>
                            <td class="px-6 py-4">{{ $request->statusLabel() }}</td>
                            <td class="whitespace-nowrap px-6 py-4">{{ $request->created_at->format('d M Y, H:i') }}</td>
                            <td class="px-6 py-4">
                                @if ($request->status === 'successful')
                                    <a class="text-link" href="{{ route('personalization', ['result' => $request->reference]) }}">View result</a>
                                @else
                                <form method="POST" action="{{ route('personalization.check', [$request->reference]) }}" class="inline">@csrf<button type="submit" class="whitespace-nowrap rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 disabled:opacity-50">Check status</button></form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-6 py-8 text-center text-slate-500">No personalization requests yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
    </x-service-availability>
</div>
