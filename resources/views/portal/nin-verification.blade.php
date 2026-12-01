<div class="mx-auto max-w-4xl">
    <x-service-availability :available="$canSubmit">
    @include('portal.service-unavailable')
    <a href="{{ route('dashboard') }}" class="mb-6 inline-flex items-center gap-2 text-sm font-medium text-slate-500 transition hover:text-indigo-600">
        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M19 12H5m6-6-6 6 6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
        Back to dashboard
    </a>
    <div class="page-banner mb-7 flex items-center gap-4">
        <span class="flex size-14 shrink-0 items-center justify-center rounded-2xl bg-indigo-100 text-indigo-600">
            @include('portal.service-icon', ['serviceId' => 'nin-'.$version, 'iconClass' => 'size-5', 'imageClass' => 'size-12'])
        </span>
        <div>
            <p class="mb-1 text-xs font-semibold uppercase tracking-widest text-indigo-600">NIN services</p>
            <h1>NIN-{{ strtoupper($version) }} verification</h1>
        </div>
    </div>
    <section aria-labelledby="nin-form-heading" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl shadow-slate-200/60">
        <div class="border-b border-slate-100 px-6 py-5 sm:px-8">
            <h2 id="nin-form-heading">Verification details</h2>
            <p class="mt-1 text-sm leading-6 text-slate-500">Choose how you want to verify, then enter the required details.</p>
        </div>
        @include('portal.service-price', ['price' => $price])
        @if ($chargeErrors)
            <p class="px-6 pt-4 text-xs leading-5 text-amber-700 sm:px-8">Provider verification errors, including no record found, are charged. Server errors, unavailable services, insufficient funds, and connection failures are refunded.</p>
        @endif
        <form method="POST" data-verification-form action="{{ route('nin.'.$version.'.submit') }}" class="flex flex-col gap-6 p-6 sm:p-8">@csrf<input type="hidden" name="requestKey" value="{{ $requestKey }}"><noscript><button type="submit" class="button button-secondary" name="_configure" value="1" formnovalidate>Update form</button></noscript>
            <div>
                <label for="verification-method" class="mb-2 block text-sm font-medium">Verification method</label>
                <select name="method" data-configure id="verification-method" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-base focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                    <option value="nin" @selected((string) data_get($form, 'method', '') === (string) ('nin'))>NIN</option>
                    <option value="phone" @selected((string) data_get($form, 'method', '') === (string) ('phone'))>PHONE</option>
                    <option value="demographics" @selected((string) data_get($form, 'method', '') === (string) ('demographics'))>DEMOGRAPHICS</option>
                </select>
                @error('method') <p role="alert" class="mt-2 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            @if ($method === 'nin')
                <div>
                    <label for="verification-nin" class="mb-2 block text-sm font-medium">NIN number</label>
                    <input name="nin" id="verification-nin" type="text" inputmode="numeric" autocomplete="off" placeholder="Enter your 11-digit NIN" required minlength="11" maxlength="11" pattern="[0-9]{11}" aria-describedby="nin-help nin-error" @error('nin') aria-invalid="true" @enderror class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-base placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 font-mono">
                    <p id="nin-help" class="mt-2 text-xs text-slate-400">Enter exactly 11 digits.</p>
                    @error('nin') <p id="nin-error" role="alert" class="mt-2 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            @elseif ($method === 'phone')
                <div>
                    <label for="verification-phone" class="mb-2 block text-sm font-medium">Phone number</label>
                    <input name="phone" value="{{ data_get($form, 'phone', '') }}" id="verification-phone" type="tel" autocomplete="tel" placeholder="08012345678 or +2348012345678" required maxlength="25" aria-describedby="phone-help phone-error" @error('phone') aria-invalid="true" @enderror class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-base placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                    <p id="phone-help" class="mt-2 text-xs text-slate-400">Accepted with or without the +234 country code.</p>
                    @error('phone') <p id="phone-error" role="alert" class="mt-2 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            @elseif ($method === 'demographics')
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    @foreach (['first_name' => ['First name', 'given-name'], 'surname' => ['Surname', 'family-name'], 'middle_name' => ['Middle name (optional)', 'additional-name']] as $field => $details)
                        <div>
                            <label for="verification-{{ $field }}" class="mb-2 block text-sm font-medium">{{ $details[0] }}</label>
                            <input placeholder="Enter your {{ strtolower($details[0]) }}" name="{{ $field }}" value="{{ data_get($form, $field, '') }}" id="verification-{{ $field }}" type="text" autocomplete="{{ $details[1] }}" maxlength="100" @required($field !== 'middle_name') aria-describedby="{{ $field }}-error" @error($field) aria-invalid="true" @enderror class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-base focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                            @error($field) <p id="{{ $field }}-error" role="alert" class="mt-2 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                    @endforeach
                    <div>
                        <label for="verification-dob" class="mb-2 block text-sm font-medium">Date of birth</label>
                        <input name="dob" value="{{ data_get($form, 'dob', '') }}" id="verification-dob" type="date" autocomplete="bday" required max="{{ now()->toDateString() }}" aria-describedby="dob-error" @error('dob') aria-invalid="true" @enderror class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                        @error('dob') <p id="dob-error" role="alert" class="mt-2 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="verification-gender" class="mb-2 block text-sm font-medium">Gender</label>
                        <select name="gender" id="verification-gender" required aria-describedby="gender-error" @error('gender') aria-invalid="true" @enderror class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-base focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                            <option value="" @selected((string) data_get($form, 'gender', '') === (string) (''))>Select gender</option>
                            <option value="male" @selected((string) data_get($form, 'gender', '') === (string) ('male'))>Male</option>
                            <option value="female" @selected((string) data_get($form, 'gender', '') === (string) ('female'))>Female</option>
                        </select>
                        @error('gender') <p id="gender-error" role="alert" class="mt-2 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            @endif

            <div>
                <label for="verification-consent" class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4">
                    <input name="consent" @checked(data_get($form, 'consent', '')) id="verification-consent" type="checkbox" value="1" required aria-describedby="consent-error" @error('consent') aria-invalid="true" @enderror class="mt-1 size-4 shrink-0 rounded border-slate-300 accent-indigo-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-500">
                    <span class="text-sm leading-6 text-slate-600">I consent to the use of the details provided for this NIN verification.</span>
                </label>
                @error('consent') <p id="consent-error" role="alert" class="mt-2 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="border-t border-slate-100 pt-6">
                <button type="submit" @disabled(! $canSubmit) class="flex w-full items-center justify-center gap-2 rounded-xl bg-indigo-600 px-6 py-3.5 text-sm font-medium text-white shadow-lg shadow-indigo-500/20 transition hover:bg-indigo-700 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-indigo-500 disabled:cursor-wait disabled:opacity-60 sm:w-auto">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="m12 3 8 4v5c0 4-4 7-8 9-4-2-8-5-8-9V7l8-4Z" stroke-linejoin="round"/><path d="m8 12 3 3 5-6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <span data-verify-label>Verify</span>
                    
                </button>
            </div>
            @if ($showAvailability)
                <p role="status" class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm leading-6 text-amber-800">Submission successful. Reference: {{ $submittedReference }}. Your demographics request has been saved for admin review.</p>
            @endif
            @error('verification')
                <p role="alert" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm leading-6 text-red-700">{{ $message }}</p>
            @enderror
        </form>
    </section>
    @include('portal.verification-history', ['serviceName' => 'NIN-'.strtoupper($version), 'resultRoute' => 'nin.'.$version.'.result'])
    @include('portal.manual-request-history', ['requests' => $manualHistory])
    </x-service-availability>
</div>
