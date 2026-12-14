<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user?->role === 'volunteer') {
            abort_unless($request->routeIs('admin.race-day', 'admin.race-day.search', 'admin.registrations.kit-pickup', 'admin.logout'), 403);
            return $next($request);
        }
        if (!$user || $user->role !== 'admin') {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Administrator access required.'], 403);
            }

            return redirect()->route('admin.login');
        }
        return $next($request);
    }
}
