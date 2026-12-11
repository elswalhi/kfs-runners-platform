<?php

namespace App\Services;

use App\Models\BusBooking;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BusCapacity
{
    public const LIMIT = 31;

    public function remaining(): int
    {
        return max(0, self::LIMIT - BusBooking::count());
    }

    // Call inside a transaction before any action that can add an active booking.
    public function lockAndEnsureSpace(string $bag = 'default'): void
    {
        $this->lock();
        if (BusBooking::count() >= self::LIMIT) {
            throw ValidationException::withMessages(['capacity' => __('The bus is full. If you already transferred, contact the team about your payment.')])->errorBag($bag);
        }
    }

    public function lock(): void
    {
        DB::table('bus_capacity_lock')->where('id', 1)->lockForUpdate()->first();
    }
}
