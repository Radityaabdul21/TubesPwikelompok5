<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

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
        Gate::define('access-admin', function (User $user): bool {
            $allowedEmails = config('cranial_game.admin_emails', []);

            if (! is_array($allowedEmails) || $allowedEmails === []) {
                return false;
            }

            return in_array(mb_strtolower(trim($user->email)), $allowedEmails, true);
        });
    }
}
