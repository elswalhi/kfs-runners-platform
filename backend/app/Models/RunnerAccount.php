<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class RunnerAccount extends Authenticatable implements MustVerifyEmail
{
    use Notifiable;

    protected $fillable = [
        'email', 'email_verified_at', 'password',
        'first_name', 'last_name', 'phone', 'phone_country_code',
        'nationality', 'country_of_residence', 'id_type',
        'birth_date', 'gender', 'team_name', 'id_number', 'identity_locked_at',
    ];

    protected $hidden = [
        'email', 'email_verified_at', 'password',
        'first_name', 'last_name', 'phone', 'phone_country_code',
        'nationality', 'country_of_residence', 'id_type',
        'birth_date', 'gender', 'team_name', 'id_number', 'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'identity_locked_at' => 'datetime',
            'birth_date' => 'date',
            'id_number' => 'encrypted',
            'password' => 'hashed',
        ];
    }

    public function savedIdNumber(): ?string
    {
        try {
            $number = $this->id_number;
        } catch (DecryptException $exception) {
            report($exception);

            return null;
        }

        return filled($number) ? (string) $number : null;
    }

    public function maskedIdNumber(): ?string
    {
        $number = $this->savedIdNumber();
        if ($number === null) {
            return null;
        }

        $visible = min(4, max(1, strlen($number) - 2));

        return str_repeat('•', max(4, strlen($number) - $visible)) . substr($number, -$visible);
    }

    public function isIdentityLocked(): bool
    {
        return $this->identity_locked_at !== null && $this->hasCompleteProfile();
    }

    public function hasPassword(): bool
    {
        return filled($this->password);
    }

    public function hasCompleteProfile(): bool
    {
        return $this->email_verified_at !== null
            && filled($this->first_name)
            && filled($this->last_name)
            && filled($this->phone)
            && $this->birth_date !== null
            && in_array($this->gender, ['male', 'female'], true)
            && $this->savedIdNumber() !== null;
    }

    public function getAuthPassword(): ?string
    {
        return $this->password;
    }

    public function fullPhone(): string
    {
        $code = trim((string) ($this->phone_country_code ?: '+20'));
        $phone = trim((string) $this->phone);
        if ($phone === '') {
            return '';
        }
        if (str_starts_with($phone, '+')) {
            return $phone;
        }

        return $code . ' ' . ltrim($phone, '0');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    public function identityCorrectionRequests(): HasMany
    {
        return $this->hasMany(IdentityCorrectionRequest::class);
    }
}
