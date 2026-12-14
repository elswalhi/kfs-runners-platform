<?php

namespace App\Http\Controllers\Web;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AdminWebAuthController
{
    public function showLogin()
    {
        if (auth()->check() && in_array(auth()->user()->role, ['admin', 'volunteer'], true)) {
            return redirect()->route(auth()->user()->role === 'admin' ? 'admin.dashboard' : 'admin.race-day');
        }

        return view('admin.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:190'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        if (! Auth::attempt($credentials) || ! in_array($request->user()?->role, ['admin', 'volunteer'], true)) {
            Auth::logout();
            throw ValidationException::withMessages(['email' => ['The supplied administrator credentials are invalid.']]);
        }

        $request->session()->regenerate();

        return $request->user()->role === 'volunteer' ? redirect()->route('admin.race-day') : redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
