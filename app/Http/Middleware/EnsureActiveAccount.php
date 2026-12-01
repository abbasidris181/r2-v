<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check() && ! Auth::user()->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $message = 'Your account is suspended. Please contact support.';

            return redirect()->route('home')->with([
                'status' => $message,
                'toast' => ['type' => 'error', 'message' => $message],
            ]);
        }

        return $next($request);
    }
}
