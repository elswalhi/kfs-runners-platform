<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RaceKitPrice extends Model
{
    use HasFactory;
    protected $fillable = ['race_id', 'kit_type', 'label', 'requires_shirt', 'price', 'currency', 'is_active'];
    protected function casts(): array { return ['price' => 'decimal:2', 'is_active' => 'boolean', 'requires_shirt' => 'boolean']; }
    public function needsShirt(): bool { return $this->requires_shirt || ($this->kit_type === 'full' && $this->label === null); }
    public function race(): BelongsTo { return $this->belongsTo(Race::class); }
}
