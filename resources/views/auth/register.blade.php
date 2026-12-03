<x-layout title="Create your account">
    <section class="panel panel-wide" aria-labelledby="page-title">
        <header class="panel-heading">
            <h1 id="page-title" class="page-title">Create your account</h1>
            <p class="page-description">Enter your details to get started with {{ config('app.name') }}.</p>
        </header>

        <form method="POST" action="{{ route('register.store') }}" class="account-form">
            @csrf

            <div class="grid gap-4 sm:grid-cols-3">
                <x-form-field name="first_name" placeholder="Enter your first name" label="First name" autocomplete="given-name" maxlength="80" />
                <x-form-field name="middle_name" placeholder="Enter your middle name" label="Middle name (optional)" autocomplete="additional-name"
                    maxlength="80" :required="false" />
                <x-form-field name="surname" placeholder="Enter your surname" label="Surname" autocomplete="family-name" maxlength="80" />
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-form-field name="nin" placeholder="Enter your 11-digit NIN" label="National Identification Number (NIN)" inputmode="numeric"
                    autocomplete="off" pattern="[0-9]{11}" maxlength="11" :restore="false" />
                <x-form-field name="phone" placeholder="e.g. 08012345678" label="Phone number" type="tel" autocomplete="tel"
                    maxlength="16" pattern="[+]?[0-9]{7,15}" />
            </div>
            <x-form-field name="business" placeholder="Enter your business name" label="Business name" autocomplete="organization" maxlength="255" />
            <x-form-field name="email" placeholder="name@example.com" label="Email address" type="email" autocomplete="email" maxlength="254" />
            <x-form-field name="password" placeholder="Create a password" label="Password" type="password" autocomplete="new-password"
                minlength="8" maxlength="72" hint="Use at least 8 characters." />
            <x-form-field name="password_confirmation" placeholder="Re-enter your password" label="Confirm password" type="password"
                autocomplete="new-password" minlength="8" maxlength="72" />

            <button class="button button-primary w-full" type="submit">Create account</button>
        </form>

        <p class="panel-footer">
            Already have an account? <a class="text-link" href="{{ route('login') }}">Sign in</a>
        </p>
    </section>
</x-layout>
