<?php

use App\Enums\Role;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Compro\DashboardController as ComproDashboardController;
use App\Http\Controllers\Exports\ExportController;
use App\Http\Controllers\Files\AttachmentController;
use App\Http\Controllers\Manager\DashboardController as ManagerDashboardController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Staff\DashboardController as StaffDashboardController;
use App\Models\LoginNotification;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (! auth()->check()) {
        return redirect()->route('login');
    }

    return redirect()->route(Role::from(auth()->user()->role)->dashboardRoute());
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', AuthenticatedSessionController::class)->name('login');
    Route::post('/login', AuthenticatedSessionController::class);
});

Route::middleware('auth')->group(function (): void {
    Route::get('/dashboard', function () {
        return redirect()->route(Role::from(auth()->user()->role)->dashboardRoute());
    })->name('dashboard');

    Route::middleware('role:admin')->group(function (): void {
        Route::get('/admin/dashboard', DashboardController::class)->name('admin.dashboard');
    });

    Route::middleware('role:manager')->group(function (): void {
        Route::get('/manager/dashboard', ManagerDashboardController::class)->name('manager.dashboard');
    });

    Route::middleware('role:staf')->group(function (): void {
        Route::get('/staff/dashboard', StaffDashboardController::class)->name('staff.dashboard');
    });

    Route::middleware('role:admin_compro')->group(function (): void {
        Route::get('/compro/dashboard', ComproDashboardController::class)->name('compro.dashboard');
    });

    Route::get('/profile', ProfileController::class)->name('profile');
    Route::put('/profile', ProfileController::class)->name('profile.update');
    Route::put('/password', PasswordController::class)->name('password.update');
    Route::post('/notifications/read', function () {
        $user = auth()->user();
        $query = LoginNotification::query();

        if ($user->role === 'admin') {
            $query->whereIn('role', ['manager', 'staf', 'admin_compro']);
        } else {
            $query->where('user_id', $user->id);
        }

        $query->whereNull('read_at')->update(['read_at' => now()]);

        return back();
    })->name('notifications.read');
    Route::get('/exports/{subject}', [ExportController::class, 'download'])->name('exports.download');
    Route::get('/files/{attachment}', [AttachmentController::class, 'show'])->name('files.show');
    Route::post('/logout', LogoutController::class)->name('logout');
});
