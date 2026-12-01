<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Shared hosts terminate TLS in front of PHP; keep generated URLs on HTTPS.
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        // Shared data for the application shell (topbar notification bell).
        View::composer('layouts.app', function ($view) {
            $user = auth()->user();

            $view->with([
                'layoutNotifications' => $user
                    ? $user->notifications()->latest()->limit(6)->get()
                    : collect(),
                'layoutUnreadCount' => $user
                    ? $user->notifications()->whereNull('read_at')->count()
                    : 0,
            ]);
        });
    }
}
