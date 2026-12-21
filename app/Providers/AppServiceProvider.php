<?php

namespace App\Providers;

use App\Policies\BranchPolicy;
use App\Policies\ItemPolicy;
use App\Policies\ShiftPolicy;
use App\Policies\SchedulePolicy;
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
        // Shift abilities
        Gate::define('shift.viewAny', [ShiftPolicy::class, 'viewAny']);
        Gate::define('shift.create', [ShiftPolicy::class, 'create']);
        Gate::define('shift.update', [ShiftPolicy::class, 'update']);
        Gate::define('shift.delete', [ShiftPolicy::class, 'delete']);

        // Schedule abilities
        Gate::define('schedule.viewAny', [SchedulePolicy::class, 'viewAny']);
        Gate::define('schedule.create', [SchedulePolicy::class, 'create']);
        Gate::define('schedule.update', [SchedulePolicy::class, 'update']);
        Gate::define('schedule.delete', [SchedulePolicy::class, 'delete']);
    }
}
