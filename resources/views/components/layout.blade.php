@props(['title'])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title }} · {{ config('app.name') }}</title>
        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="site">
        <header class="site-header">
            <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 site-nav">
                <a class="brand flex items-center gap-2" href="{{ route('home') }}" aria-label="{{ config('app.name') }} home">
                    @if (config('site.logo_path'))
                        <img src="{{ route('site.logo') }}" alt="" class="size-8 shrink-0 rounded object-contain sm:size-10">
                    @endif
                    {{ config('app.name') }}
                </a>

                <nav aria-label="Account">
                    @auth
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="button button-secondary" type="submit">Sign out</button>
                        </form>
                    @else
                        @if (request()->routeIs('login'))
                            <a class="button button-secondary" href="{{ route('register') }}">Create account</a>
                        @else
                            <a class="button button-secondary" href="{{ route('login') }}">Sign in</a>
                        @endif
                    @endauth
                </nav>
            </div>
        </header>

        <main class="page">
            {{ $slot }}
        </main>
        <x-request-feedback />
    </body>
</html>
