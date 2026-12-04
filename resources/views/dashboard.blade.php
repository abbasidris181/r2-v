<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $pageTitle }} · {{ config('app.name') }}</title>
        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="site">
<div x-data="{ sidebarOpen: false, desktop: window.matchMedia('(min-width: 64rem)').matches }" x-on:resize.window="desktop = window.matchMedia('(min-width: 64rem)').matches; if (desktop) sidebarOpen = false" x-on:keydown.escape.window="sidebarOpen = false" class="min-h-screen">
    <a href="#main-content" class="sr-only z-50 rounded-lg bg-indigo-600 p-3 text-white focus:not-sr-only focus:fixed focus:left-4 focus:top-4">Skip to content</a>
    <div x-cloak x-show="sidebarOpen && !desktop" x-transition.opacity x-on:click="sidebarOpen = false" class="fixed inset-0 z-40 bg-slate-950/50 backdrop-blur-sm" aria-hidden="true"></div>

    <aside id="dashboard-sidebar" x-cloak x-show="sidebarOpen || desktop" x-trap.inert.noscroll="sidebarOpen && !desktop" x-bind:role="desktop ? null : 'dialog'" x-bind:aria-modal="sidebarOpen && !desktop ? 'true' : null" aria-label="Sidebar navigation" class="app-sidebar fixed inset-y-0 left-0 z-50 flex w-72 max-w-[85vw] flex-col border-r border-white/10 bg-ink text-white">
        <div class="flex h-20 shrink-0 items-center justify-between gap-3 border-b border-white/10 px-6">
            <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-3 font-bold tracking-tight">
                @if (config('site.logo_path'))
                    <img src="{{ route('site.logo') }}" alt="" class="size-10 shrink-0 rounded-xl object-contain">
                @else
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-indigo-600 text-white shadow-lg shadow-indigo-500/20" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" class="size-6"><path d="m12 3 8 5-8 5-8-5 8-5Zm-8 9 8 5 8-5M4 16l8 5 8-5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                @endif
                <span class="truncate text-lg">{{ config('app.name') }}</span>
            </a>
            <button type="button" x-on:click="sidebarOpen = false" class="rounded-lg p-2 text-sidebar-muted hover:bg-white/5 focus-visible:outline-2 focus-visible:outline-indigo-500 lg:hidden" aria-label="Close sidebar">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 6 12 12M6 18 18 6" stroke-linecap="round"/></svg>
            </button>
        </div>
        <nav aria-label="Main navigation" class="flex-1 overflow-y-auto px-4 py-6">
            <a href="{{ route('dashboard') }}" @if ($pageTitle === 'Dashboard') aria-current="page" @endif @class([
                'flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold',
                'bg-indigo-50 text-indigo-700' => $pageTitle === 'Dashboard',
                'text-sidebar-muted hover:bg-white/5 hover:text-white' => $pageTitle !== 'Dashboard',
            ])>
                <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
                Dashboard
            </a>
            <a href="{{ route('transactions') }}" @if ($showTransactions) aria-current="page" @endif @class([
                'mt-1 flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold',
                'bg-indigo-50 text-indigo-700' => $showTransactions,
                'text-sidebar-muted hover:bg-white/5 hover:text-white' => ! $showTransactions,
            ])>
                <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3Zm3 5h6m-6 4h6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Transactions
            </a>
            <a href="{{ route('complaints') }}" @if ($showComplaints) aria-current="page" @endif @class([
                'mt-1 flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold',
                'bg-indigo-50 text-indigo-700' => $showComplaints,
                'text-sidebar-muted hover:bg-white/5 hover:text-white' => ! $showComplaints,
            ])>
                <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8v.5Z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Complains
            </a>
            @can('access-admin')
                <a href="{{ route('admin.dashboard') }}" class="mt-1 flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold text-sidebar-muted hover:bg-white/5 hover:text-white">
                    <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="m12 3 8 4v5c0 4-4 7-8 9-4-2-8-5-8-9V7l8-4Z" stroke-linejoin="round"/><path d="m8 12 3 3 5-6" stroke-linecap="round"/></svg>
                    Admin dashboard
                </a>
            @endcan
            <p class="mb-3 mt-8 px-4 text-xs font-bold tracking-[0.18em] text-sidebar-muted">SERVICES</p>
            <div class="flex flex-col gap-1">
                @foreach ($navigationServices as $serviceId => $service)
                    @if (isset($unavailableServices[$serviceId]))
                        <a href="{{ route($verificationRoutes[$serviceId]) }}" x-on:click="sidebarOpen = false" class="flex w-full items-center gap-3 rounded-xl px-4 py-2.5 text-left text-sm font-medium text-sidebar-muted hover:bg-white/5 hover:text-white">
                            <span class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-white/5" aria-hidden="true">@include('portal.service-icon', ['serviceId' => $serviceId, 'iconClass' => 'size-3.5', 'imageClass' => 'size-6'])</span>
                            <span>{{ $service['name'] }}<span class="mt-1 block text-xs text-red-400">Temporarily unavailable</span></span>
                        </a>
                    @else
                        <a href="{{ route($verificationRoutes[$serviceId]) }}" class="flex w-full items-center gap-3 rounded-xl px-4 py-2.5 text-sm font-medium text-sidebar-muted hover:bg-white/5 hover:text-white">
                            @include('portal.service-icon', ['serviceId' => $serviceId, 'iconClass' => 'size-3.5', 'imageClass' => 'size-6'])
                            {{ $service['name'] }}
                        </a>
                    @endif
                @endforeach
            </div>
        </nav>
        <div class="border-t border-white/10 p-4">
            <div class="mb-3 rounded-xl bg-white/5 px-4 py-3">
                <p class="text-xs font-semibold uppercase tracking-wider text-sidebar-muted">Your business</p>
                <p class="mt-1 truncate text-sm font-semibold">{{ auth()->user()->business ?: auth()->user()->name }}</p>
            </div>
            <form method="POST" action="{{ route('logout') }}" class="inline">@csrf<button type="submit" class="flex w-full items-center gap-3 rounded-xl px-4 py-3 text-sm font-medium text-sidebar-muted transition hover:bg-red-500/10 hover:text-red-300 disabled:opacity-50">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M9 5H5v14h4m5-11 4 4-4 4m-6-4h10" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Sign out
            </button></form>
        </div>
    </aside>

    <div class="lg:pl-72">
        <header class="sticky top-0 z-30 flex h-12 md:h-[72px] items-center justify-between gap-4 border-b border-slate-200/80 bg-white/95 px-5 backdrop-blur-sm sm:px-8">
            <div class="flex min-w-0 items-center gap-3">
                <button type="button" x-on:click="sidebarOpen = !sidebarOpen" x-bind:aria-expanded="sidebarOpen" aria-controls="dashboard-sidebar" aria-label="Open sidebar" class="rounded-xl border border-slate-200 p-2.5 text-slate-600 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-indigo-500 lg:hidden">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16" stroke-linecap="round"/></svg>
                </button>
                <span class="truncate text-sm font-semibold">{{ $pageTitle }}</span>
            </div>
            @include('portal.account-menu')
        </header>

        <main id="main-content" class="mx-auto w-full max-w-6xl px-4 pb-28 pt-6 sm:px-6 lg:px-8 lg:pt-8">
            @if (session('status') && ! session('toast'))
                <p role="status" class="mb-6 rounded-xl border border-emerald-100 bg-emerald-50 px-5 py-4 text-sm text-emerald-700">{{ session('status') }}</p>
            @endif
            @include('portal.service-unavailable')
            @if ($content)
                {{ $content }}
            @else
            <div class="mx-auto mb-10 max-w-5xl">
                <section x-data aria-labelledby="wallet-heading" class="relative flex min-h-72 min-w-0 flex-col justify-between overflow-hidden rounded-3xl bg-ink p-6 text-white shadow-xl shadow-slate-400/30 sm:p-8">
                    <div class="pointer-events-none absolute inset-0 bg-gradient-to-br from-white/[0.04] via-transparent to-indigo-500/10" aria-hidden="true"></div>
                    <div class="pointer-events-none absolute right-0 top-0 size-80 rounded-full bg-indigo-500/10 blur-3xl" aria-hidden="true"></div>
                    <h1 id="wallet-heading" class="break-words">Welcome back, {{ auth()->user()->first_name ?: auth()->user()->name }}.</h1>
                    <div class="relative z-10 mt-8 flex flex-col gap-6">
                        <div>
                            <p class="text-sm font-medium text-slate-300">Wallet balance</p>
                            <p class="mt-2 break-words text-4xl font-bold tracking-tight tabular-nums">₦{{ \App\Money::format($walletBalance) }}</p>
                        </div>
                        <div class="flex max-w-md flex-wrap gap-3">
                            <button type="button" x-on:click="$refs.walletDialog.showModal()" class="flex flex-1 basis-44 items-center justify-center gap-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 px-4 py-3 text-sm font-medium shadow-lg transition focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-indigo-300 active:scale-[0.99]">
                                <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v8m-4-4h8" stroke-linecap="round"/></svg>
                                Fund Wallet
                            </button>
                            <a href="{{ route('transactions') }}" class="flex flex-1 basis-44 items-center justify-center gap-2 rounded-xl bg-white/10 px-4 py-3 text-sm font-semibold backdrop-blur-md transition hover:bg-white/20 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-indigo-300">
                                <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3Zm3 5h6m-6 4h6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                View Transactions
                                <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M7 17 17 7M7 7h10v10" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </a>
                        </div>
                    </div>
                    <dialog x-ref="walletDialog" @if (request()->boolean('funding') || $errors->hasAny(['funding', 'idType', 'idNumber', 'phone', 'firstName', 'lastName', 'email'])) x-init="$el.showModal()" @endif aria-labelledby="wallet-dialog-heading" class="fixed inset-0 m-auto max-h-[90dvh] w-[calc(100%-2rem)] max-w-md overflow-y-auto rounded-2xl border border-slate-200 bg-white p-8 text-slate-900 shadow-2xl backdrop:bg-slate-950/50 backdrop:backdrop-blur-sm">
                        <h2 id="wallet-dialog-heading">Fund Wallet</h2>
                        <p class="mt-2 text-sm leading-6 text-slate-500">View your dedicated bank accounts or create an account below.</p>
                        @include('portal.billstack-funding')
                        <form method="dialog" class="mt-6">
                            <button type="submit" autofocus class="w-full rounded-xl bg-indigo-600 px-4 py-3 text-sm font-medium text-white hover:bg-indigo-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-500">Back to dashboard</button>
                        </form>
                    </dialog>
                </section>
            </div>

            <section aria-labelledby="services-heading" class="mx-auto max-w-5xl">
                <div class="mb-5 flex flex-col gap-4 sm:mb-6 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <h2 id="services-heading">Explore services</h2>
                        <p class="mt-1 text-sm text-slate-500">Select a service to continue.</p>
                    </div>

                </div>
                <div class="grid grid-cols-2 gap-2 sm:gap-3 lg:grid-cols-4" aria-live="polite" aria-label="Service results">
                    @foreach ($services as $serviceId => $service)
                        <article @class([
                            'group relative flex min-h-32 min-w-0 flex-col items-center gap-2 overflow-hidden rounded-2xl border border-slate-200/80 bg-white p-2 text-center shadow-sm transition duration-200 motion-reduce:transform-none sm:min-h-40 sm:gap-3 sm:p-3',
                            'hover:-translate-y-1 hover:border-indigo-300 hover:shadow-xl',
                        ])>
                            <span class="relative flex h-10 w-full shrink-0 items-center justify-center text-indigo-600 sm:h-14" aria-hidden="true">
                                @include('portal.service-icon', ['serviceId' => $serviceId, 'iconClass' => 'size-4 sm:size-5', 'imageClass' => 'h-full w-full max-w-16 rounded-lg object-center sm:max-w-20'])
                            </span>
                            <div class="flex w-full flex-1 flex-col items-center justify-center gap-1">
                                <h3 class="min-h-8 w-full break-words text-xs font-medium leading-tight tracking-tight sm:min-h-10 sm:text-sm">{{ $service['name'] }}</h3>
                                @if (isset($unavailableServices[$serviceId]) || ! isset($verificationRoutes[$serviceId]))
                                    <span class="inline-flex items-center justify-center gap-1 text-[9px] font-medium leading-tight text-slate-500 transition group-hover:text-indigo-600 sm:text-[10px]">
                                        {{ isset($unavailableServices[$serviceId]) ? 'View history' : 'Coming soon' }}
                                        <svg class="hidden size-3 shrink-0 sm:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M5 12h14m-5-5 5 5-5 5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                    </span>
                                @endif
                            </div>
                            @if (isset($unavailableServices[$serviceId]))
                                <span title="Temporarily unavailable" class="absolute right-1 top-1 rounded-full bg-red-50 px-1.5 py-0.5 text-[8px] font-semibold text-red-700 sm:right-2 sm:top-2 sm:text-[10px]">Unavailable</span>
                            @endif
                            @if (isset($verificationRoutes[$serviceId]))
                                <a href="{{ route($verificationRoutes[$serviceId]) }}" aria-label="View {{ $service['name'] }}" class="absolute inset-0 rounded-2xl focus-visible:outline-2 focus-visible:-outline-offset-4 focus-visible:outline-indigo-500"></a>

                            @endif
                        </article>
                    @endforeach
                </div>
            </section>
            </div>
            @endif
            <footer class="mt-10 border-t border-slate-200/80 text-xs text-slate-400">&copy; {{ date('Y') }} {{ config('app.name') }}. All rights reserved.</footer>
        </main>
    </div>

    @if ($whatsappUrl !== null)
        <a id="whatsapp-support-link" href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer" aria-label="Chat on WhatsApp" class="whatsapp-support-button fixed bottom-6 left-6 z-30 flex size-14 items-center justify-center rounded-full bg-[#25D366] text-white transition hover:scale-105 hover:bg-emerald-500 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-emerald-500 motion-reduce:transform-none lg:left-80">
            <svg class="size-8" viewBox="0 0 32 32" fill="currentColor" aria-hidden="true"><path d="M16.04 3a12.87 12.87 0 0 0-11.1 19.4L3.1 29l6.77-1.78A12.94 12.94 0 1 0 16.04 3Zm0 23.57a10.7 10.7 0 0 1-5.46-1.5l-.4-.24-4.02 1.06 1.07-3.91-.26-.42a10.75 10.75 0 1 1 9.07 5.01Zm5.9-8.02c-.32-.16-1.9-.94-2.2-1.05-.3-.1-.51-.16-.73.16-.21.32-.83 1.05-1.02 1.27-.19.21-.38.24-.7.08-.32-.16-1.36-.5-2.58-1.6-.96-.85-1.6-1.9-1.79-2.22-.19-.32-.02-.5.14-.66.14-.14.32-.38.48-.56.16-.19.21-.32.32-.54.1-.21.05-.4-.03-.56-.08-.16-.72-1.75-.99-2.4-.26-.63-.53-.54-.73-.55h-.62c-.21 0-.56.08-.86.4-.3.33-1.12 1.1-1.12 2.67s1.15 3.1 1.31 3.31c.16.22 2.26 3.46 5.48 4.85.77.33 1.37.53 1.84.68.77.24 1.47.2 2.02.12.62-.1 1.9-.78 2.17-1.53.27-.75.27-1.39.19-1.52-.08-.14-.3-.22-.62-.38Z"/></svg>
            <span class="sr-only">Opens WhatsApp in a new tab</span>
        </a>
    @endif

</div>
        <x-request-feedback />
    </body>
</html>
