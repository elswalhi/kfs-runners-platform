<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Race;
use App\Models\RaceKitPrice;
use App\Models\Registration;
use App\Models\RegistrationPhase;
use Illuminate\Support\Carbon;

class EventPricingService
{
    /**
     * Resolve the active registration phase for an event at a given timestamp.
     */
    public function activePhase(Event $event, ?Carbon $at = null): ?RegistrationPhase
    {
        $now = $at ?? now();
        $phases = $event->relationLoaded('registrationPhases')
            ? $event->registrationPhases
            : $event->registrationPhases()->get();

        return $phases
            ->filter(fn (RegistrationPhase $phase) => $phase->isActiveAt($now))
            ->sortBy('sort_order')
            ->first();
    }

    /**
     * Compute the effective price for a race kit variant, phase, and pricing tier.
     *
     * @return array{amount: float, currency: string, phase: ?RegistrationPhase, tier: string, deadline: ?Carbon}
     */
    public function resolvePrice(Event $event, RaceKitPrice $kitPrice, string $tier = 'resident', ?Carbon $at = null): array
    {
        $tier = ($event->pricing_tiers_enabled && $tier === 'international') ? 'international' : 'resident';

        if ($event->free_registration) {
            return [
                'amount' => 0.0,
                'currency' => $kitPrice->currency ?: 'EGP',
                'phase' => $this->activePhase($event, $at),
                'tier' => $tier,
                'deadline' => $event->registration_closes_at,
            ];
        }

        $phase = $this->activePhase($event, $at);
        if ($phase) {
            $phasePrice = $kitPrice->relationLoaded('phasePrices')
                ? $kitPrice->phasePrices->firstWhere('registration_phase_id', $phase->id)
                : $kitPrice->phasePrices()->where('registration_phase_id', $phase->id)->where('is_active', true)->first();

            if ($phasePrice && $phasePrice->is_active) {
                $amount = ($tier === 'international' && $phasePrice->international_price !== null)
                    ? (float) $phasePrice->international_price
                    : (float) $phasePrice->price;

                return [
                    'amount' => $amount,
                    'currency' => $phasePrice->currency ?: ($kitPrice->currency ?: 'EGP'),
                    'phase' => $phase,
                    'tier' => $tier,
                    'deadline' => $phase->ends_at,
                ];
            }
        }

        $amount = ($tier === 'international' && $kitPrice->international_price !== null)
            ? (float) $kitPrice->international_price
            : (float) $kitPrice->price;

        return [
            'amount' => $amount,
            'currency' => $kitPrice->currency ?: 'EGP',
            'phase' => $phase,
            'tier' => $tier,
            'deadline' => $phase?->ends_at ?? $event->registration_closes_at,
        ];
    }

    /**
     * Count active occupied seats (paid or non-expired pending) for a race or specific kit variant.
     */
    public function occupiedCount(Race $race, ?string $kitType = null): int
    {
        $query = Registration::query()
            ->where('race_id', $race->id)
            ->whereIn('payment_status', ['paid', 'pending']);

        if ($kitType !== null) {
            $query->where('kit_type', $kitType);
        }

        return $query->count();
    }

    public function remainingCapacity(Race $race, ?RaceKitPrice $kitPrice = null): ?int
    {
        $limits = [];
        if ($race->capacity !== null) {
            $limits[] = max(0, $race->capacity - $this->occupiedCount($race));
        }
        if ($kitPrice && $kitPrice->capacity !== null) {
            $limits[] = max(0, $kitPrice->capacity - $this->occupiedCount($race, $kitPrice->kit_type));
        }

        return $limits ? min($limits) : null;
    }

    public function isKitAvailable(Event $event, Race $race, RaceKitPrice $kitPrice, ?Carbon $at = null): bool
    {
        if (! $race->is_active || ! $kitPrice->is_active) {
            return false;
        }

        $status = $this->eventStatus($event, $at);
        if ($status !== 'open') {
            return false;
        }

        $remaining = $this->remainingCapacity($race, $kitPrice);

        return $remaining === null || $remaining > 0;
    }

    public function isAgeEligible(?Carbon $birthDate, Event $event, Race $race, ?RaceKitPrice $kitPrice = null): bool
    {
        $minAge = $kitPrice?->min_age ?? $race->min_age;
        $maxAge = $race->max_age;

        if ($minAge === null && $maxAge === null) {
            return true;
        }
        if (! $birthDate) {
            return false;
        }

        $asOf = $event->starts_at ?? now();
        $age = $birthDate->diff($asOf)->y;

        if ($minAge !== null && $age < $minAge) {
            return false;
        }
        if ($maxAge !== null && $age > $maxAge) {
            return false;
        }

        return true;
    }

    /**
     * Determine public event status key:
     * 'previous' | 'coming_soon' | 'closed' | 'sold_out' | 'open'
     */
    public function eventStatus(Event $event, ?Carbon $at = null): string
    {
        $now = $at ?? now();

        if (! $event->is_current && $event->starts_at && $event->starts_at->isPast()) {
            return 'previous';
        }
        if (! $event->is_current && ! $event->registration_enabled) {
            return 'previous';
        }

        if (in_array($event->registration_status_override, ['coming_soon', 'closed', 'sold_out', 'open'], true)) {
            return $event->registration_status_override;
        }

        if ($event->registration_opens_at && $now->lt($event->registration_opens_at)) {
            return 'coming_soon';
        }
        if ($event->registration_closes_at && $now->gt($event->registration_closes_at)) {
            return 'closed';
        }
        if (! $event->registration_enabled) {
            return $event->starts_at && $event->starts_at->isFuture() ? 'coming_soon' : 'closed';
        }

        // Check if every active race/kit has sold out (only if capacities are configured)
        $races = $event->relationLoaded('races')
            ? $event->races->where('is_active', true)
            : $event->races()->where('is_active', true)->with(['kitPrices' => fn ($q) => $q->where('is_active', true)])->get();

        if ($races->isNotEmpty()) {
            $hasAnyCap = $races->contains(fn (Race $r) => $r->capacity !== null || $r->kitPrices->contains(fn (RaceKitPrice $k) => $k->capacity !== null));
            if ($hasAnyCap) {
                $anyOpen = false;
                foreach ($races as $race) {
                    $kits = $race->kitPrices->where('is_active', true);
                    foreach ($kits as $kit) {
                        $rem = $this->remainingCapacity($race, $kit);
                        if ($rem === null || $rem > 0) {
                            $anyOpen = true;
                            break 2;
                        }
                    }
                }
                if (! $anyOpen) {
                    return 'sold_out';
                }
            }
        }

        return 'open';
    }

    public function statusLabel(string $status): string
    {
        return match ($status) {
            'open' => __('Open for Registration'),
            'coming_soon' => __('Coming Soon'),
            'sold_out' => __('Sold Out'),
            'closed' => __('Registration Closed'),
            'previous' => __('Previous Event'),
            default => __(ucfirst($status)),
        };
    }

    /**
     * Lowest active price across an event's active races & kits (for event cards).
     *
     * @return array{amount: float, currency: string}|null
     */
    public function startingPrice(Event $event, string $tier = 'resident', ?Carbon $at = null): ?array
    {
        if ($event->free_registration) {
            return ['amount' => 0.0, 'currency' => 'EGP'];
        }

        $races = $event->relationLoaded('races')
            ? $event->races->where('is_active', true)
            : $event->races()->where('is_active', true)->with(['kitPrices' => fn ($q) => $q->where('is_active', true)->with('phasePrices')])->get();

        $lowest = null;
        $currency = 'EGP';
        foreach ($races as $race) {
            foreach ($race->kitPrices->where('is_active', true) as $kit) {
                $resolved = $this->resolvePrice($event, $kit, $tier, $at);
                if ($lowest === null || $resolved['amount'] < $lowest) {
                    $lowest = $resolved['amount'];
                    $currency = $resolved['currency'];
                }
            }
        }

        return $lowest !== null ? ['amount' => $lowest, 'currency' => $currency] : null;
    }
}
