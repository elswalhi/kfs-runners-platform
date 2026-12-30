<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class RegistrationPhase extends Model
{
    protected $fillable = [
        'event_id', 'name', 'name_ar', 'slug',
        'starts_at', 'ends_at', 'sort_order', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function kitPhasePrices(): HasMany
    {
        return $this->hasMany(RaceKitPhasePrice::class);
    }

    public function translatedName(): string
    {
        $ar = app()->getLocale() === 'ar' ? $this->name_ar : null;

        return filled($ar) ? $ar : $this->name;
    }

    public function isActiveAt(?Carbon $at = null): bool
    {
        if (! $this->is_active) {
            return false;
        }
        $now = $at ?? now();

        return $now->greaterThanOrEqualTo($this->starts_at) && $now->lessThanOrEqualTo($this->ends_at);
    }
}
