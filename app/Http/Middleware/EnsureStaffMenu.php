<?php

namespace App\Http\Middleware;

use App\Enums\StaffMenu;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureStaffMenu
{
    public function handle(Request $request, Closure $next, string $menu): Response
    {
        $user = $request->user();

        if ($user === null) {
            abort(403);
        }

        if ($user->role !== 'staf') {
            return $next($request);
        }

        $allowed = StaffMenu::tryFrom($menu);

        if ($allowed === null || ! $user->hasStaffMenu($allowed)) {
            abort(403);
        }

        return $next($request);
    }
}
