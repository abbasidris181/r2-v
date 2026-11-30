<div class="mx-auto max-w-4xl">
    <x-service-availability :available="$canSubmit">
        @include('portal.service-unavailable')
        <a href="{{ route('dashboard') }}" class="mb-6 inline-flex text-sm font-medium text-slate-500 hover:text-indigo-600">Back to dashboard</a>
        <div class="page-banner mb-7 flex items-center gap-4">
            <span class="flex size-14 shrink-0 items-center justify-center rounded-2xl">
                @include('portal.service-icon', ['serviceId' => 'bvn-license-onboarding', 'iconClass' => 'size-5', 'imageClass' => 'size-12'])
            </span>
            <div>
                <p class="mb-1 text-xs font-semibold uppercase tracking-widest">BVN services</p>
                <h1>BVN license onboarding</h1>
                <p class="mt-2 text-sm text-slate-500">Android BVN enrollment user requirements</p>
            </div>
        </div>
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            @include('portal.service-price', ['price' => $price])
            <form method="POST" action="{{ route('bvn.onboarding.submit') }}" class="flex flex-col gap-6 p-6 sm:p-8">@csrf<input type="hidden" name="requestKey" value="{{ $requestKey }}"><noscript><button type="submit" class="button button-secondary" name="_configure" value="1" formnovalidate>Update form</button></noscript>
                <div>
                    <h2>Agent details</h2>
                    <p class="mt-2 text-sm text-slate-500">Complete all fields. Your region is filled automatically when you select a state.</p>
                </div>
                <div class="grid gap-5 sm:grid-cols-2">
                    @foreach ($fields as $field => $label)
                        <div @class(['sm:col-span-2' => $field === 'address'])>
                            <label for="onboarding-{{ $field }}" class="mb-2 block text-sm font-medium">{{ $label }}</label>
                            @if ($field === 'state')
                                <select id="onboarding-state" name="details[state]" data-configure required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-base">
                                    <option value="" @selected((string) data_get($form, 'details'.'.'.'state', '') === (string) (''))>Select state or FCT</option>
                                    @foreach ($states as $value => $name)<option value="{{ $value }}" @selected((string) data_get($form, 'details'.'.'.'state', '') === (string) ($value))>{{ $name }}</option>@endforeach
                                </select>
                            @elseif ($field === 'lga')
                                <select id="onboarding-lga" name="details[lga]" required @disabled($lgas === []) class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-base disabled:opacity-50">
                                    <option value="" @selected((string) data_get($form, 'details'.'.'.'lga', '') === (string) (''))>{{ $lgas === [] ? 'Select a state first' : 'Select LGA' }}</option>
                                    @foreach ($lgas as $name)<option value="{{ $name }}" @selected((string) data_get($form, 'details'.'.'.'lga', '') === (string) ($name))>{{ $name }}</option>@endforeach
                                </select>
                            @elseif ($field === 'region')
                                <input id="onboarding-region" value="{{ $pageController->region() }}" readonly aria-readonly="true" placeholder="Select a state to see its region" class="w-full rounded-xl border border-slate-200 bg-slate-100 px-4 py-3 text-base">
                            @elseif ($field === 'address')
                                <textarea placeholder="Enter your complete residential address" id="onboarding-address" name="details[address]" rows="3" maxlength="1000" required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-base">{{ data_get($form, 'details'.'.'.'address', '') }}</textarea>
                            @else
                                <input @if ($field !== 'dob') placeholder="{{ match ($field) { 'email' => 'name@example.com', 'phone' => 'e.g. 08012345678', 'bvn' => 'Enter your 11-digit BVN', 'account_number' => 'Enter your 10-digit account number', default => 'Enter your '.strtolower($label) } }}" @endif id="onboarding-{{ $field }}" name="details[{{ $field }}]" value="{{ data_get($form, 'details'.'.'.$field, '') }}" type="{{ match ($field) { 'dob' => 'date', 'email' => 'email', 'phone' => 'tel', default => 'text' } }}" required
                                    @if ($field === 'dob') max="{{ now()->toDateString() }}"
                                    @elseif (in_array($field, ['bvn', 'account_number'], true)) inputmode="numeric" minlength="{{ $field === 'bvn' ? 11 : 10 }}" maxlength="{{ $field === 'bvn' ? 11 : 10 }}" pattern="[0-9]{{ $field === 'bvn' ? '{11}' : '{10}' }}" autocomplete="off"
                                    @else maxlength="{{ match ($field) { 'email' => 254, 'phone' => 25, 'account_name' => 200, default => 150 } }}" @endif
                                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-base">
                            @endif
                            @error('details.'.$field)<p role="alert" class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>
                    @endforeach
                </div>
                <button type="submit" @disabled(! $canSubmit) class="rounded-xl bg-indigo-600 px-6 py-3 text-sm font-medium text-white hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50 sm:self-start">Submit request</button>
                @if ($showAvailability)
                    <p role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-700">Submission successful. Reference: {{ $submittedReference }}. Your request has been saved for admin review.</p>
                @endif
            </form>
        </section>
        @include('portal.manual-request-history', ['requests' => $history])
    </x-service-availability>
</div>
