<div class="mx-auto max-w-4xl">
    <x-service-availability :available="$canSubmit">
    <a href="{{ route('nin.modification') }}" class="mb-6 inline-flex items-center gap-2 text-sm font-medium text-slate-500 hover:text-indigo-600">← Back to NIN modification</a>
    <div class="page-banner mb-7">
        <h1>NIN modification</h1>
    </div>
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        @include('portal.service-price', ['price' => $price])
        @include('portal.service-unavailable')
        <form method="POST" action="{{ route('nin.modification.submit') }}" class="flex flex-col gap-6" enctype="multipart/form-data">@csrf<input type="hidden" name="requestKey" value="{{ $requestKey }}"><noscript><button type="submit" class="button button-secondary" name="_configure" value="1" formnovalidate>Update form</button></noscript>
            <fieldset>
                <legend class="mb-2 text-sm font-medium">Modification type</legend>
                <p class="mb-3 text-xs text-slate-500">Select one or more modification types.</p>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    @foreach (['name' => 'Name', 'phone' => 'Phone number', 'dob' => 'DOB', 'dob_above_5' => 'DOB above 5 years', 'dob_above_10' => 'DOB above 10 years', 'dob_above_15' => 'DOB above 15 years', 'address' => 'Address', 'gender' => 'Gender'] as $key => $label)
                        <label for="modification-type-{{ $key }}" class="inline-flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 px-4 py-3 text-sm">
                            <input id="modification-type-{{ $key }}" name="types[]" data-configure @checked(in_array($key, (array) data_get($form, 'types', ''), true)) type="checkbox" value="{{ $key }}" class="size-4 rounded accent-indigo-600">
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
                @error('types') <p role="alert" class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                @error('types.*') <p role="alert" class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
            </fieldset>
            <div>
                <label for="modification-nin" class="mb-2 block text-sm font-medium">NIN</label>
                <input id="modification-nin" name="nin" placeholder="Enter your 11-digit NIN" type="text" inputmode="numeric" autocomplete="off" minlength="11" maxlength="11" pattern="[0-9]{11}" required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-base">
                @error('nin') <p role="alert" class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                @foreach ($pageController->fields() as $key => $field)
                    <div @class(['sm:col-span-2' => $field['type'] === 'textarea'])>
                        <label for="modification-{{ $key }}" class="mb-2 block text-sm font-medium">{{ $field['label'] }}</label>
                        @if ($field['type'] === 'textarea')
                            <textarea placeholder="Enter the complete new address" id="modification-{{ $key }}" name="details[{{ $key }}]" rows="4" maxlength="1000" required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-base">{{ data_get($form, 'details'.'.'.$key, '') }}</textarea>
                        @elseif ($field['type'] === 'select')
                            <select id="modification-{{ $key }}" name="details[{{ $key }}]" required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-base">
                                <option value="" @selected((string) data_get($form, 'details'.'.'.$key, '') === (string) (''))>Select gender</option>
                                <option value="male" @selected((string) data_get($form, 'details'.'.'.$key, '') === (string) ('male'))>Male</option>
                                <option value="female" @selected((string) data_get($form, 'details'.'.'.$key, '') === (string) ('female'))>Female</option>
                            </select>
                        @else
                            <input id="modification-{{ $key }}" name="details[{{ $key }}]" value="{{ data_get($form, 'details'.'.'.$key, '') }}" type="{{ $field['type'] }}" @if ($field['type'] !== 'date') placeholder="{{ $field['type'] === 'tel' ? 'Enter the new phone number' : 'Enter '.strtolower($field['label']) }}" @endif @required($field['required']) @if ($field['type'] === 'date') max="{{ now()->toDateString() }}" @else maxlength="{{ $field['type'] === 'tel' ? 25 : 100 }}" @endif class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-base">
                        @endif
                        @error('details.'.$key) <p role="alert" class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                @endforeach
            </div>
            @if ($pageController->requiresPhoto())
                <div>
                    <label for="modification-photo" class="mb-2 block text-sm font-medium">Clear photo</label>
                    <input id="modification-photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp" required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm">
                    <p class="mt-2 text-xs text-slate-500">Upload a clear, well-lit photo. JPG, PNG, or WebP, up to 5 MB.</p>
                    <p role="status" class="mt-2 text-sm text-slate-500">Uploading photo...</p>
                    @error('photo') <p role="alert" class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            @endif
            <button type="submit" @disabled(! $canSubmit) class="rounded-xl bg-indigo-600 px-6 py-3 text-sm font-medium text-white hover:bg-indigo-700 disabled:opacity-50 sm:self-start">Continue</button>
            @if ($showAvailability)
                <p role="status" class="rounded-xl bg-amber-50 p-4 text-sm text-amber-800">Submission successful. Reference: {{ $submittedReference }}. Your request has been saved for admin review.</p>
            @endif
        </form>
    </section>
    @include('portal.manual-request-history', ['requests' => $history])
    </x-service-availability>
</div>
