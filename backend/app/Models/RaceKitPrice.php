<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RaceKitPrice extends Model
{
    use HasFactory;

    protected $fillable = [
        'race_id', 'kit_type', 'label', 'requires_shirt',
        'price', 'international_price', 'currency', 'is_active',
        'capacity', 'min_age', 'description', 'description_ar',
        'included_items', 'included_items_ar',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'international_price' => 'decimal:2',
            'is_active' => 'boolean',
            'requires_shirt' => 'boolean',
            'capacity' => 'integer',
            'min_age' => 'integer',
        ];
    }

    public function needsShirt(): bool
    {
        return $this->requires_shirt || ($this->kit_type === 'full' && $this->label === null);
    }

    public function translated(string $field): ?string
    {
        $ar = app()->getLocale() === 'ar' ? $this->getAttribute($field . '_ar') : null;

        return filled($ar) ? $ar : $this->getAttribute($field);
    }

    public function race(): BelongsTo
    {
        return $this->belongsTo(Race::class);
    }

    public function phasePrices(): HasMany
    {
        return $this->hasMany(RaceKitPhasePrice::class);
    }
}
