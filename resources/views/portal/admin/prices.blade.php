<x-admin-shell title="Prices" section="prices">
    <div class="page-banner mb-7">
        <h1>Prices</h1>
        <p>Set prices in naira. Leave a price blank to unset it, or enter 0 to make it free. Bulk IPE is priced per tracking ID.</p>
    </div>
    <form method="POST" action="{{ route('admin.prices.save') }}" class="flex flex-col gap-6">@csrf
        <fieldset @disabled(! auth()->user()->can('prices.edit')) class="grid gap-5 xl:grid-cols-2">
            @foreach ($catalog as $service => $group)
                <section class="rounded-2xl border border-border bg-white p-6">
                    <h2 class="mb-4">{{ $group['label'] }}</h2>
                    <div class="grid gap-4 sm:grid-cols-2">
                        @foreach ($group['methods'] as $method => $label)
                            <div class="grid content-start gap-2">
                                <label class="field-label" for="price-{{ $service }}-{{ $method }}">{{ $label }} (₦)</label>
                                <input class="field-input" id="price-{{ $service }}-{{ $method }}" name="prices[{{ $service }}][{{ $method }}]" value="{{ data_get($form, 'prices'.'.'.$service.'.'.$method, '') }}" inputmode="decimal">
                                @error("prices.$service.$method") <p class="field-error">{{ $message }}</p> @enderror
                                @if (in_array($service, $verificationServices, true))
                                    <label class="flex items-center gap-2 text-sm">
                                        <input type="checkbox" name="chargeErrors[{{ $service }}][{{ $method }}]" value="1" @checked(data_get($form, 'chargeErrors'.'.'.$service.'.'.$method, ''))> Charge eligible lookup failures
                                    </label>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </fieldset>
        @can('prices.edit')
            <div><button class="button button-primary" type="submit">Save prices</button></div>
        @endcan
    </form>
</x-admin-shell>
