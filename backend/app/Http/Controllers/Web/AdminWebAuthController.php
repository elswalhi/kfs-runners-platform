<?php

namespace App\Http\Controllers\Web;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AdminWebAuthController
{
    public function showLogin()
    {
        if (auth()->check() && in_array(auth()->user()->role, ['admin', 'volunteer', 'event_manager', 'finance', 'store_manager'], true)) {
            return redirect()->route($this->homeRoute(auth()->user()->role));
        }

        return view('admin.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:190'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        if (! Auth::attempt($credentials) || ! in_array($request->user()?->role, ['admin', 'volunteer', 'event_manager', 'finance', 'store_manager'], true)) {
            Auth::logout();
            throw ValidationException::withMessages(['email' => ['The supplied administrator credentials are invalid.']]);
        }

        $request->session()->regenerate();

        return $request->user()->role === 'admin' ? redirect()->intended(route('admin.dashboard')) : redirect()->route($this->homeRoute($request->user()->role));
    }

    private function homeRoute(string $role): string
    {
        return match ($role) { 'volunteer' => 'admin.race-day', 'event_manager' => 'admin.events.index', 'finance' => 'admin.payments', 'store_manager' => 'admin.shop.index', default => 'admin.dashboard' };
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
