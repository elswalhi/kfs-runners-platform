<?php

namespace App\Http\Controllers\Web;

use App\Models\Event;
use App\Models\EventPhoto;
use App\Services\EventPricingService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

class PublicEventController
{
    public function index(EventPricingService $pricing)
    {
        $upcomingEvents = Event::query()
            ->where('is_published', true)
            ->where('is_current', true)
            ->with([
                'coverPhoto',
                'registrationPhases',
                'races' => fn ($q) => $q->where('is_active', true)->with(['kitPrices' => fn ($k) => $k->where('is_active', true)->with('phasePrices')]),
            ])
            ->withCount(['photos', 'races'])
            ->orderBy('starts_at')
            ->get()
            ->map(function (Event $event) use ($pricing) {
                $status = $pricing->eventStatus($event);
                $event->setAttribute('computed_status', $status);
                $event->setAttribute('computed_status_label', $pricing->statusLabel($status));
                $event->setAttribute('computed_starting_price', $pricing->startingPrice($event));
                $event->setAttribute('computed_active_phase', $pricing->activePhase($event));

                return $event;
            });

        $events = Event::query()
            ->where('is_published', true)
            ->where('is_current', false)
            ->with(['coverPhoto'])
            ->withCount('photos')
            ->orderByDesc('event_year')
            ->orderBy('sort_order')
            ->get()
            ->map(function (Event $event) use ($pricing) {
                $event->setAttribute('computed_status', 'previous');
                $event->setAttribute('computed_status_label', $pricing->statusLabel('previous'));

                return $event;
            });

        return view('site.events.index', compact('events', 'upcomingEvents'));
    }

    public function show(Event $event, EventPricingService $pricing)
    {
        abort_unless($event->is_published, 404);
        $event->load([
            'photos' => fn ($query) => $query->orderBy('sort_order')->orderBy('id'),
            'coverPhoto',
            'registrationPhases' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')->orderBy('starts_at'),
            'addons' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')->orderBy('id'),
            'races' => fn ($query) => $query->where('is_active', true)
                ->with(['kitPrices' => fn ($prices) => $prices->where('is_active', true)->with('phasePrices')])
                ->orderBy('sort_order'),
        ]);

        $raceDateTime = $event->starts_at
            ? Carbon::parse($event->starts_at->format('Y-m-d H:i:s'), 'Africa/Cairo')->toIso8601String()
            : null;

        $eventStatus = $pricing->eventStatus($event);
        $eventStatusLabel = $pricing->statusLabel($eventStatus);
        $activePhase = $pricing->activePhase($event);
        $startingPrice = $pricing->startingPrice($event);

        $racePricing = [];
        foreach ($event->races as $race) {
            foreach ($race->kitPrices as $kit) {
                $racePricing[$kit->id] = [
                    'resident' => $pricing->resolvePrice($event, $kit, 'resident'),
                    'international' => $event->pricing_tiers_enabled ? $pricing->resolvePrice($event, $kit, 'international') : null,
                    'remaining' => $pricing->remainingCapacity($race, $kit),
                    'available' => $pricing->isKitAvailable($event, $race, $kit),
                ];
            }
        }

        return view('site.events.show', compact(
            'event',
            'raceDateTime',
            'eventStatus',
            'eventStatusLabel',
            'activePhase',
            'startingPrice',
            'racePricing',
        ));
    }

    public function photo(EventPhoto $photo)
    {
        abort_unless($photo->event?->is_published, 404);

        if ($photo->isExternalUrl()) {
            return redirect()->away($photo->publicUrl());
        }

        return $this->streamUploadedPhoto($photo);
    }

    private function streamUploadedPhoto(EventPhoto $photo)
    {
        $path = $photo->path;
        $expectedPrefix = 'events/' . $photo->event_id . '/';
        abort_unless(is_string($path) && str_starts_with($path, $expectedPrefix) && ! str_contains($path, '..'), 404);
        abort_unless(Storage::disk('public')->exists($path), 404);

        $absolutePath = Storage::disk('public')->path($path);
        abort_unless(is_file($absolutePath), 404);

        $mimeType = Storage::disk('public')->mimeType($path) ?: 'image/jpeg';

        return response()->file($absolutePath, [
            'Content-Type' => $mimeType,
            'Cache-Control' => 'public, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
