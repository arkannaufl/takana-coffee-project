<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\LoginNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        if ($request->isMethod('get')) {
            if (Auth::check()) {
                return redirect()->route(
                    Auth::user()->role === 'admin'
                        ? 'admin.dashboard'
                        : 'dashboard',
                );
            }

            return view('auth.login');
        }

        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt([
            'email' => $credentials['email'],
            'password' => $credentials['password'],
            'role' => 'admin',
        ], $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi tidak sesuai, atau akun ini bukan akun Admin.',
            ]);
        }

        $request->session()->regenerate();
        LoginNotification::create([
            'user_id' => Auth::id(),
            'role' => Auth::user()->role,
        ]);

        return redirect()->intended(route('admin.dashboard'));
    }
}
