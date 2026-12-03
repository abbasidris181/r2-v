<x-layout title="Sign in">
    <section class="panel" aria-labelledby="page-title">
        <header class="panel-heading">
            <h1 id="page-title" class="page-title">Sign in</h1>
            <p class="page-description">Enter your email and password to access your account.</p>
        </header>

        <form method="POST" action="{{ route('login.store') }}" class="account-form">
            @csrf

            <x-form-field name="email" placeholder="name@example.com" label="Email address" type="email" autocomplete="email" maxlength="254" />
            <x-form-field name="password" placeholder="Enter your password" label="Password" type="password" autocomplete="current-password" maxlength="72" />

            <button class="button button-primary w-full" type="submit">Sign in</button>
        </form>

        <p class="panel-footer">
            New to {{ config('app.name') }}? <a class="text-link" href="{{ route('register') }}">Create an account</a>
        </p>
    </section>
</x-layout>
