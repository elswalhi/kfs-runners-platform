<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IdentityCorrectionRequest extends Model
{
    public const ALLOWED_FIELDS = [
        'first_name',
        'last_name',
        'nationality',
        'gender',
        'birth_date',
        'id_type',
        'id_number',
    ];

    protected $fillable = [
        'runner_account_id',
        'field_name',
        'current_value',
        'requested_value',
        'reason',
        'status',
        'reviewed_by',
        'review_notes',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'current_value' => 'encrypted',
            'requested_value' => 'encrypted',
            'reviewed_at' => 'datetime',
        ];
    }

    public function runnerAccount(): BelongsTo
    {
        return $this->belongsTo(RunnerAccount::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function maskedValue(?string $value): ?string
    {
        if (! filled($value)) {
            return null;
        }
        if ($this->field_name === 'id_number') {
            $visible = min(4, max(1, strlen($value) - 2));

            return str_repeat('•', max(4, strlen($value) - $visible)) . substr($value, -$visible);
        }

        return $value;
    }
}
