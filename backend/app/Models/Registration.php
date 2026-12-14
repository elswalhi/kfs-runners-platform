<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use DateTimeInterface;
use Illuminate\Support\Carbon;
use Illuminate\Contracts\Encryption\DecryptException;

class Registration extends Model
{
    use HasFactory;

    protected $fillable = [
        'registration_code', 'bib_number', 'race_id', 'promo_code_id', 'promo_code', 'team_id', 'runner_account_id', 'kit_type', 'kit_label',
        'first_name', 'last_name', 'email', 'phone', 'birth_date', 'gender', 'id_number',
        'shirt_size', 'team_name', 'document_path', 'status', 'payment_status',
        'amount', 'discount_amount', 'original_amount', 'currency', 'notes', 'kit_collected_at', 'kit_collected_by',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'bib_number' => 'integer',
            'id_number' => 'encrypted',
            'amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'original_amount' => 'decimal:2',
            'kit_collected_at' => 'datetime',
        ];
    }

    public function decryptedIdNumber(): ?string
    {
        try {
            $idNumber = $this->id_number;
        } catch (DecryptException $exception) {
            report($exception);

            return null;
        }

        return filled($idNumber) ? (string) $idNumber : null;
    }

    public function maskedIdNumber(): ?string
    {
        $idNumber = $this->decryptedIdNumber();

        return $idNumber !== null ? '••••••' . substr($idNumber, -4) : null;
    }

    public function ageOn(DateTimeInterface|string|null $date = null): ?int
    {
        if (! $this->birth_date) {
            return null;
        }

        $asOf = $date instanceof DateTimeInterface ? Carbon::instance($date) : Carbon::parse($date ?? now());

        return $this->birth_date->diff($asOf)->y;
    }

    public function race(): BelongsTo { return $this->belongsTo(Race::class); }
    public function kitPrice(): ?RaceKitPrice { $race = $this->race; return $race?->relationLoaded('kitPrices') ? $race->kitPrices->firstWhere('kit_type', $this->kit_type) : $race?->kitPrices()->where('kit_type', $this->kit_type)->first(); }
    public function kitLabel(): string { return $this->kit_label ?: ($this->kitPrice()?->label ?: ucfirst((string) $this->kit_type) . ' Kit'); }
    public function runnerAccount(): BelongsTo { return $this->belongsTo(RunnerAccount::class); }
    public function promoCode(): BelongsTo { return $this->belongsTo(PromoCode::class); }
    public function team(): BelongsTo { return $this->belongsTo(Team::class); }
    public function payments(): HasMany { return $this->hasMany(Payment::class); }
    public function kitCollectedBy(): BelongsTo { return $this->belongsTo(User::class, 'kit_collected_by'); }
}
