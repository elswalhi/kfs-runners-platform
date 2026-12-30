<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Event extends Model
{
    use HasFactory;

    protected $fillable = [
        'title', 'title_ar', 'slug', 'event_year', 'location', 'location_ar',
        'summary', 'summary_ar', 'description', 'description_ar',
        'registration_url', 'source_url', 'drive_url', 'is_published', 'sort_order',
        'starts_at', 'registration_opens_at', 'registration_closes_at',
        'is_current', 'registration_enabled', 'require_runner_account', 'pricing_tiers_enabled',
        'registration_status_override', 'payments_enabled',
        'countdown_enabled', 'is_default', 'qr_fields', 'invitation_required',
        'free_registration', 'registration_fields', 'confirmation_subject', 'confirmation_message',
        'terms_version', 'terms_text', 'terms_text_ar',
        'schedule', 'schedule_ar', 'kit_pickup', 'kit_pickup_ar', 'map_url',
        'rules', 'rules_ar', 'age_restrictions', 'age_restrictions_ar',
        'included_items', 'included_items_ar', 'faq',
    ];

    protected function casts(): array
    {
        return [
            'event_year' => 'integer',
            'is_published' => 'boolean',
            'is_current' => 'boolean',
            'registration_enabled' => 'boolean',
            'require_runner_account' => 'boolean',
            'pricing_tiers_enabled' => 'boolean',
            'payments_enabled' => 'boolean',
            'countdown_enabled' => 'boolean',
            'invitation_required' => 'boolean',
            'free_registration' => 'boolean',
            'registration_fields' => 'array',
            'faq' => 'array',
            'is_default' => 'boolean',
            'qr_fields' => 'array',
            'sort_order' => 'integer',
            'starts_at' => 'datetime',
            'registration_opens_at' => 'datetime',
            'registration_closes_at' => 'datetime',
        ];
    }

    public function photos(): HasMany
    {
        return $this->hasMany(EventPhoto::class);
    }

    public function requiredRegistrationFields(): array
    {
        return $this->registration_fields ?? ['birthDate', 'gender', 'idNumber'];
    }

    public function coverPhoto(): HasOne
    {
        return $this->hasOne(EventPhoto::class)->where('is_cover', true);
    }

    public function races(): HasMany
    {
        return $this->hasMany(Race::class);
    }

    public function kitTemplates(): HasMany
    {
        return $this->hasMany(EventKitTemplate::class);
    }

    public function registrationPhases(): HasMany
    {
        return $this->hasMany(RegistrationPhase::class)->orderBy('sort_order')->orderBy('starts_at');
    }

    public function addons(): HasMany
    {
        return $this->hasMany(EventAddon::class)->orderBy('sort_order')->orderBy('id');
    }

    public function registrations(): HasManyThrough
    {
        return $this->hasManyThrough(Registration::class, Race::class);
    }

    public function translated(string $field): ?string
    {
        $translated = app()->getLocale() === 'ar' ? $this->getAttribute($field . '_ar') : null;

        return filled($translated) ? $translated : $this->getAttribute($field);
    }

    public function translatedFaq(): array
    {
        $items = $this->faq ?? [];
        if (! is_array($items)) {
            return [];
        }
        $isAr = app()->getLocale() === 'ar';

        return array_values(array_filter(array_map(function ($item) use ($isAr) {
            if (! is_array($item)) {
                return null;
            }
            $q = $isAr && filled($item['question_ar'] ?? null) ? $item['question_ar'] : ($item['question'] ?? null);
            $a = $isAr && filled($item['answer_ar'] ?? null) ? $item['answer_ar'] : ($item['answer'] ?? null);
            if (! filled($q) || ! filled($a)) {
                return null;
            }

            return ['question' => $q, 'answer' => $a];
        }, $items)));
    }
}
