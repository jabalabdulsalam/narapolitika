<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::define('manage-settings', fn (User $user): bool => $user->isAdmin());
        Gate::define('manage-headlines', fn (User $user): bool => $user->isAdmin());
        Gate::define('view-all-statistics', fn (User $user): bool => $user->isAdmin());
    }
}
