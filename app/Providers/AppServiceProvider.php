<?php

namespace App\Providers;

use App\Models\User;
use App\Policies\UserPolicy;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void {

    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {

            Gate::policy(User::class, UserPolicy::class);


            
         RateLimiter::for('tasks', function (Request $request) {
            return Limit::perMinute(2)->by($request->user()?->id ?: $request->ip())->response(function () {
                return response('Too many attempts. Try again after some times.', 429);
            });
        });

        // RateLimiter::for('tasks', function (Request $request) {
        //     return Limit::perMinute(5)->by($request->user()?->id ?: $request->ip());
        // });



    }
}
