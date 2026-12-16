<?php

namespace App\Providers;

use App\Enums\UserRole;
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
        $isAdministrator = fn (User $user): bool => $user->hasRole(UserRole::Admin);

        Gate::define('manage-institutions', $isAdministrator);
        Gate::define('manage-representatives', $isAdministrator);
        Gate::define('manage-users', $isAdministrator);

        RateLimiter::for('public-api', fn (Request $request): Limit => Limit::perMinute(60)->by($request->ip()));

        RateLimiter::for('login', function (Request $request): array {
            $email = $request->input('email');
            $email = is_string($email) ? Str::lower(trim($email)) : '';

            return [
                Limit::perMinute(30)->by('ip:'.$request->ip()),
                Limit::perMinute(5)->by('email:'.$request->ip().'|'.$email),
            ];
        });
    }
}
