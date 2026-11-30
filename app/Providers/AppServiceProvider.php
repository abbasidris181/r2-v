<?php

namespace App\Providers;

use App\AdminAccess;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {

        foreach (array_merge(['access-admin', 'roles.manage', 'wallet.adjust'], array_keys(AdminAccess::permissions())) as $ability) {
            Gate::define($ability, function (User $user) use ($ability): bool {
                $current = $user->fresh();

                return $current !== null && AdminAccess::allows($current, $ability);
            });
        }

        RateLimiter::for('login', function (Request $request): array {
            $email = $request->input('email');
            $identifier = is_string($email) ? Str::lower($email) : '';

            return [
                Limit::perMinute(30)->by('ip:'.$request->ip()),
                Limit::perMinute(5)->by('account:'.hash('sha256', $identifier.'|'.$request->ip())),
            ];
        });
    }
}
