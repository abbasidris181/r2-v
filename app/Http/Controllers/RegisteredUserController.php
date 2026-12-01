<?php

namespace App\Http\Controllers;

use App\Models\User;
use Closure;
use Illuminate\Auth\Events\Registered;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RegisteredUserController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        abort_if(config('site.registration_disabled'), 503, 'This action is temporarily unavailable.');

        $attributes = $request->validate([
            'first_name' => ['required', 'string', 'max:80'],
            'middle_name' => ['nullable', 'string', 'max:80'],
            'surname' => ['required', 'string', 'max:80'],
            'nin' => ['required', 'string', 'regex:/\A[0-9]{11}\z/'],
            'phone' => ['required', 'string', 'regex:/\A\+?[0-9]{7,15}\z/'],
            'business' => ['required', 'string', 'max:255'],
            'email' => ['bail', 'required', 'string', 'email', 'max:254', Rule::unique(User::class)],
            'password' => [
                'bail', 'required', 'string', 'min:8', 'confirmed',
                function (string $attribute, string $value, Closure $fail): void {
                    if (strlen($value) > 72 || str_contains($value, "\0")) {
                        $fail('Choose a password of at most 72 bytes with no null characters.');
                    }
                },
            ],
        ], [
            'nin.regex' => 'Enter your 11-digit NIN.',
            'phone.regex' => 'Enter 7 to 15 digits with an optional leading +.',
        ]);

        $attributes['name'] = implode(' ', array_filter([
            $attributes['first_name'],
            $attributes['middle_name'] ?? null,
            $attributes['surname'],
        ], fn (?string $part): bool => $part !== null));

        try {
            $user = User::create($attributes);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => __('validation.unique', ['attribute' => 'email'])]);
        }

        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();

        return to_route('dashboard')->with('status', 'Your account was created successfully.');
    }
}
