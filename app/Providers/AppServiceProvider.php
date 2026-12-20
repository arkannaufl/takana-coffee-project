<?php

namespace App\Providers;

use App\Policies\BranchPolicy;
use App\Policies\ItemPolicy;
use App\Policies\UserPolicy;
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
        Gate::define('branch.viewAny', [BranchPolicy::class, 'viewAny']);
        Gate::define('item.viewAny', [ItemPolicy::class, 'viewAny']);
        Gate::define('user.viewAny', [UserPolicy::class, 'viewAny']);
    }
}
