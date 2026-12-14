<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EventKitTemplate extends Model
{
    protected $fillable = ['kit_type', 'label', 'price', 'requires_shirt'];

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'requires_shirt' => 'boolean'];
    }
}
