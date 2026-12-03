@props(['serviceId'])

<div class="mb-4 flex items-center gap-3 rounded-xl bg-paper px-4 py-2 text-ink">
    <span class="flex size-9 shrink-0 items-center justify-center text-indigo-600" aria-hidden="true">
        @include('portal.service-icon', ['serviceId' => $serviceId, 'iconClass' => 'size-5', 'imageClass' => 'size-9'])
    </span>
    <h1 class="min-w-0 text-xl leading-tight sm:text-2xl">{{ $slot }}</h1>
</div>
