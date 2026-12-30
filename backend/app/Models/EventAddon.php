<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventAddon extends Model
{
    protected $fillable = [
        'event_id', 'name', 'name_ar', 'description', 'description_ar',
        'price', 'international_price', 'currency', 'capacity', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'international_price' => 'decimal:2',
            'capacity' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function translated(string $field): ?string
    {
        $ar = app()->getLocale() === 'ar' ? $this->getAttribute($field . '_ar') : null;

        return filled($ar) ? $ar : $this->getAttribute($field);
    }

    public function priceForTier(string $tier = 'resident'): float
    {
        if ($tier === 'international' && $this->international_price !== null) {
            return (float) $this->international_price;
        }

        return (float) $this->price;
    }
}
