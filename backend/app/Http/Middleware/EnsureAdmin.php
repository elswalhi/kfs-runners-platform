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
        if (in_array($user?->role, ['finance', 'store_manager', 'event_manager'], true)) {
            $allowed = match ($user->role) {
                'finance' => $request->routeIs('admin.payments', 'admin.shop.sales', 'admin.shop.orders', 'admin.shop.orders.show', 'admin.shop.orders.export', 'admin.shop.orders.receipt', 'admin.shop.orders.receipt.download', 'admin.shop.orders.update', 'admin.bus.index', 'admin.bus.show', 'admin.bus.export', 'admin.bus.receipt', 'admin.bus.receipt.preview', 'admin.bus.payment', 'admin.logout'),
                'store_manager' => $request->routeIs('admin.shop.*', 'admin.logout'),
                'event_manager' => $request->routeIs('admin.events.index', 'admin.events.switch', 'admin.events.configure', 'admin.events.settings.update', 'admin.events.races.*', 'admin.events.kit-templates.*', 'admin.events.invitations.*', 'admin.events.edit', 'admin.events.update', 'admin.events.photos.*', 'admin.events.drive.sync', 'admin.race-day', 'admin.race-day.search', 'admin.registrations', 'admin.registrations.show', 'admin.registrations.update', 'admin.registrations.document', 'admin.registrations.send-qr', 'admin.registrations.export', 'admin.registrations.kit-pickup', 'admin.logout'),
            };
            abort_unless($allowed, 403);
            if ($user->role === 'event_manager') {
                $event = $request->route('event');
                $registration = $request->route('registration');
                $eventId = $event?->id ?? $registration?->race?->event_id;
                if ($request->routeIs('admin.events.switch')) $eventId = $request->input('event');
                if ($request->routeIs('admin.registrations', 'admin.registrations.export')) $eventId = $request->query('event_id');
                if ($registration) abort_unless($eventId !== null, 403);
                if ($eventId !== null) abort_unless($user->raceDayEvents()->where('events.id', $eventId)->exists(), 403);
                if ($request->routeIs('admin.registrations', 'admin.registrations.export')) abort_unless($eventId !== null, 403);
                if ($event && $request->routeIs('admin.events.settings.update', 'admin.events.update') && $request->has('is_default')) abort_if($request->boolean('is_default') !== (bool) $event->is_default, 403);
            }
            return $next($request);
        }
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
