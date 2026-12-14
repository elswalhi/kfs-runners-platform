<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventInvitation extends Model
{
    protected $fillable = ['event_id', 'token_hash', 'used_at', 'revoked_at', 'registration_id'];
    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return ['used_at' => 'datetime', 'revoked_at' => 'datetime'];
    }

    public function event(): BelongsTo { return $this->belongsTo(Event::class); }
    public function registration(): BelongsTo { return $this->belongsTo(Registration::class); }
}
