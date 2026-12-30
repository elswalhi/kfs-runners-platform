<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RaceKitPhasePrice extends Model
{
    protected $fillable = [
        'race_kit_price_id', 'registration_phase_id',
        'price', 'international_price', 'currency', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'international_price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function kitPrice(): BelongsTo
    {
        return $this->belongsTo(RaceKitPrice::class, 'race_kit_price_id');
    }

    public function phase(): BelongsTo
    {
        return $this->belongsTo(RegistrationPhase::class, 'registration_phase_id');
    }
}
