<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\ProfileController;
use App\Models\LoginNotification;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (! auth()->check()) {
        return redirect()->route('login');
    }

    return redirect()->route(
        auth()->user()->role === 'admin' ? 'admin.dashboard' : 'dashboard',
    );
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', AuthenticatedSessionController::class)->name('login');
    Route::post('/login', AuthenticatedSessionController::class);
});

Route::middleware('auth')->group(function (): void {
    Route::get('/dashboard', function () {
        $role = auth()->user()->role;

        return match ($role) {
            'admin' => redirect()->route('admin.dashboard'),
            'manager' => redirect('/manager/dashboard'),
            'staf' => redirect('/staff/dashboard'),
            'admin_compro' => redirect('/compro/dashboard'),
            default => abort(403),
        };
    })->name('dashboard');

    Route::middleware('role:admin')->group(function (): void {
        Route::get('/admin/dashboard', DashboardController::class)->name('admin.dashboard');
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
    Route::post('/logout', LogoutController::class)->name('logout');
});
