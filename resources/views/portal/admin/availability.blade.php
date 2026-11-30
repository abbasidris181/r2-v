<x-admin-shell title="Service availability" section="availability">
    <div class="page-banner mb-7">
        <h1>Service availability</h1>
        <p>Hide a service from the catalog, or pause new submissions while keeping its history accessible.</p>
    </div>
    <form method="POST" action="{{ route('admin.availability.save') }}" class="flex flex-col gap-6">@csrf
        <fieldset @disabled(! auth()->user()->can('availability.edit')) class="grid gap-5 xl:grid-cols-2">
            @foreach ($catalog as $service => $group)
                <section class="rounded-2xl border border-border bg-white p-6">
                    <h2 class="mb-4">{{ $group['label'] }}</h2>
                    @isset($services[$service])
                        <div class="mb-4 flex flex-wrap gap-4 border-b border-border pb-4">
                            <label class="flex items-center gap-2"><input type="checkbox" name="visibility[{{ $service }}]" value="1" @checked(data_get($form, 'visibility'.'.'.$service, ''))> Visible in catalog</label>
                            <label class="flex items-center gap-2"><input type="checkbox" name="paused[{{ $service }}]" value="1" @checked(data_get($form, 'paused'.'.'.$service, ''))> Pause service</label>
                        </div>
                    @endisset
                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach ($group['methods'] as $method => $label)
                            <label class="flex items-center gap-2 text-sm">
                                <input type="checkbox" name="methods[{{ $service }}][{{ $method }}]" value="1" @checked(data_get($form, 'methods'.'.'.$service.'.'.$method, ''))> Pause {{ $label }}
                            </label>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </fieldset>
        @if ($errors->any()) <p class="field-error" role="alert">{{ $errors->first() }}</p> @endif
        @can('availability.edit')
            <div><button type="submit" class="button button-primary">Save availability</button></div>
        @endcan
    </form>
</x-admin-shell>
