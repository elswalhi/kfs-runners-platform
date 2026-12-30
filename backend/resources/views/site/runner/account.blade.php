@extends('site.layout')

@section('title', __('Runner account') . ' · KFS Runners')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/kfs-runner.css') }}">
    <style>
        .runner-lock-banner { background: #fff8eb; border: 1px solid #f5d08a; color: #7a4b00; border-radius: 8px; padding: 11px 14px; font-size: 12px; line-height: 1.6; margin: 12px 0 16px; }
        html.dark .runner-lock-banner { background: #2c220f; border-color: #6b4e16; color: #fde68a; }
        .runner-field input[readonly], .runner-field select:disabled { background: #eef2f0; color: #4f645c; cursor: not-allowed; }
        html.dark .runner-field input[readonly], html.dark .runner-field select:disabled { background: #131f1a; color: #8da49a; }
        .runner-phone-row { display: grid; grid-template-columns: 140px minmax(0, 1fr); gap: 8px; }
        .runner-section-stack { display: grid; gap: 18px; margin-top: 18px; }
        .runner-correction-badge { display: inline-block; padding: 2px 8px; border-radius: 99px; font-size: 11px; font-weight: 700; }
        .runner-correction-badge--pending { background: #fef3c7; color: #92400e; }
        .runner-correction-badge--approved { background: #dcfce7; color: #166534; }
        .runner-correction-badge--rejected { background: #fee2e2; color: #991b1b; }
        @media (max-width: 640px) { .runner-phone-row { grid-template-columns: 115px minmax(0, 1fr); } }
    </style>
@endpush

@section('content')
    @php $isAr = app()->getLocale() === 'ar'; @endphp
    <main class="runner-page">
        <div class="runner-shell runner-account">
            <header class="runner-account-header">
                <div>
                    @if ($event)
                        <p class="runner-event-context">{{ $event->translated('title') }}</p>
                    @endif
                    <h1 class="runner-title">{{ $onboarding ? __('Set up your runner profile') : __('Runner account') }}</h1>
                    <p class="runner-description">
                        {{ $onboarding ? __('Complete your runner profile before continuing.') : __('Manage your runner profile, password, and event registrations.') }}
                    </p>
                </div>
                <form action="{{ route('runner.logout') }}" method="POST">
                    @csrf
                    @include('site.runner.flow-fields')
                    <button class="runner-button runner-button--secondary" type="submit">{{ __('Sign out') }}</button>
                </form>
            </header>

            @include('site.runner.messages')

            <div class="runner-account-grid{{ $onboarding ? ' runner-account-grid--onboarding' : '' }}">
                <div>
                    <section class="runner-card runner-profile" aria-labelledby="runner-profile-title">
                        <h2 class="runner-heading" id="runner-profile-title">{{ __('Runner details') }}</h2>
                        <p class="runner-verified">
                            @if ($runner->email_verified_at)
                                {{ __('Verified email') }} <bdi>{{ $runner->email }}</bdi>
                            @else
                                {{ __('Unverified email') }} <bdi>{{ $runner->email }}</bdi>
                                · <a class="runner-text-link" href="{{ route('runner.verification.notice') }}">{{ __('Verify now') }}</a>
                            @endif
                        </p>

                        @if ($identityLocked)
                            <div class="runner-lock-banner" role="note">
                                <strong>🔒 {{ __('Identity fields are locked') }}:</strong>
                                {{ __('Name, nationality, gender, date of birth, and ID/passport are locked to your verified account. To change any of them, submit a correction request below.') }}
                            </div>
                        @endif

                        <form class="runner-form" action="{{ route('runner.profile.update') }}" method="POST">
                            @csrf
                            @method('PATCH')
                            @include('site.runner.flow-fields')

                            <div class="runner-fields">
                                <div class="runner-field">
                                    <label for="profile-first-name">{{ __('First name') }}</label>
                                    <input id="profile-first-name" name="first_name" type="text" dir="auto" maxlength="100"
                                        value="{{ old('first_name', $runner->first_name) }}" @readonly($identityLocked) @required(! $identityLocked)>
                                </div>
                                <div class="runner-field">
                                    <label for="profile-last-name">{{ __('Last name') }}</label>
                                    <input id="profile-last-name" name="last_name" type="text" dir="auto" maxlength="100"
                                        value="{{ old('last_name', $runner->last_name) }}" @readonly($identityLocked) @required(! $identityLocked)>
                                </div>
                                <div class="runner-field">
                                    <label for="profile-phone">{{ __('Phone number') }}</label>
                                    <div class="runner-phone-row">
                                        <select name="phone_country_code" dir="ltr" aria-label="{{ __('Country code') }}">
                                            @foreach ($dialCodes as $code => $label)
                                                <option value="{{ $code }}" @selected(old('phone_country_code', $runner->phone_country_code ?: '+20') === $code)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        <input id="profile-phone" name="phone" type="tel" dir="ltr" maxlength="32" required
                                            value="{{ old('phone', $runner->phone) }}" autocomplete="tel">
                                    </div>
                                </div>
                                <div class="runner-field">
                                    <label for="profile-nationality">{{ __('Nationality') }}</label>
                                    <select id="profile-nationality" name="nationality" @disabled($identityLocked)>
                                        @foreach ($countries as $iso => $info)
                                            <option value="{{ $iso }}" @selected(old('nationality', $runner->nationality ?: 'EG') === $iso)>{{ $isAr ? $info['ar'] : $info['en'] }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="runner-field">
                                    <label for="profile-residence">{{ __('Country of residence') }}</label>
                                    <select id="profile-residence" name="country_of_residence">
                                        @foreach ($countries as $iso => $info)
                                            <option value="{{ $iso }}" @selected(old('country_of_residence', $runner->country_of_residence ?: ($runner->nationality ?: 'EG')) === $iso)>{{ $isAr ? $info['ar'] : $info['en'] }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="runner-field">
                                    <label for="profile-birth-date">{{ __('Date of birth') }}</label>
                                    <input id="profile-birth-date" name="birth_date" type="date" dir="ltr" max="{{ today()->subDay()->toDateString() }}"
                                        value="{{ old('birth_date', $runner->birth_date?->toDateString()) }}" @readonly($identityLocked) @required(! $identityLocked)>
                                </div>
                                <div class="runner-field">
                                    <label for="profile-gender">{{ __('Gender') }}</label>
                                    <select id="profile-gender" name="gender" @disabled($identityLocked) @required(! $identityLocked)>
                                        <option value="">{{ __('Choose gender') }}</option>
                                        <option value="male" @selected(old('gender', $runner->gender) === 'male')>{{ __('Male') }}</option>
                                        <option value="female" @selected(old('gender', $runner->gender) === 'female')>{{ __('Female') }}</option>
                                    </select>
                                </div>
                                <div class="runner-field">
                                    <label for="profile-id-type">{{ __('ID type') }}</label>
                                    <select id="profile-id-type" name="id_type" @disabled($identityLocked)>
                                        <option value="national_id" @selected(old('id_type', $runner->id_type ?: 'national_id') === 'national_id')>{{ __('National ID') }}</option>
                                        <option value="passport" @selected(old('id_type', $runner->id_type) === 'passport')>{{ __('Passport') }}</option>
                                    </select>
                                </div>
                                <div class="runner-field">
                                    <label for="profile-id-number">{{ __('National ID / Passport') }}</label>
                                    @if ($identityLocked)
                                        <input id="profile-id-number" type="text" dir="ltr" value="{{ $maskedId }}" readonly>
                                    @else
                                        <input id="profile-id-number" name="id_number" type="text" dir="ltr" autocomplete="off"
                                            maxlength="100" @required(! $hasSavedId)
                                            @if ($hasSavedId) placeholder="{{ $maskedId }}" @endif>
                                    @endif
                                </div>
                                <div class="runner-field">
                                    <label for="profile-team">{{ __('Team name') }} ({{ __('Optional') }})</label>
                                    <input id="profile-team" name="team_name" type="text" dir="auto" maxlength="120"
                                        value="{{ old('team_name', $runner->team_name) }}" autocomplete="organization">
                                </div>
                            </div>

                            <div class="runner-actions">
                                <button class="runner-button" type="submit">{{ $onboarding && $returnUrl ? __('Save and continue') : __('Save runner profile') }}</button>
                                @if ($returnUrl && ! $onboarding)
                                    <a class="runner-button runner-button--secondary" href="{{ $returnUrl }}">{{ __('Back to registration') }}</a>
                                @endif
                            </div>
                        </form>
                    </section>

                    <div class="runner-section-stack">
                        <section class="runner-card" aria-labelledby="runner-password-title">
                            <h2 class="runner-heading" id="runner-password-title">{{ $runner->hasPassword() ? __('Change password') : __('Set a password') }}</h2>
                            @unless ($runner->hasPassword())
                                <p class="runner-description">{{ __('Your account currently signs in with email codes (OTP). Add a password to sign in faster anytime.') }}</p>
                            @endunless
                            <form class="runner-form" action="{{ route('runner.password.set') }}" method="POST">
                                @csrf
                                @method('PUT')
                                @include('site.runner.flow-fields')
                                <div class="runner-fields">
                                    @if ($runner->hasPassword())
                                        <div class="runner-field">
                                            <label for="current-password">{{ __('Current password') }}</label>
                                            <input id="current-password" name="current_password" type="password" dir="ltr" required autocomplete="current-password">
                                        </div>
                                    @endif
                                    <div class="runner-field">
                                        <label for="new-password">{{ __('New password') }}</label>
                                        <input id="new-password" name="password" type="password" dir="ltr" required minlength="8" autocomplete="new-password">
                                    </div>
                                    <div class="runner-field">
                                        <label for="new-password-confirmation">{{ __('Confirm password') }}</label>
                                        <input id="new-password-confirmation" name="password_confirmation" type="password" dir="ltr" required minlength="8" autocomplete="new-password">
                                    </div>
                                </div>
                                <div class="runner-actions">
                                    <button class="runner-button runner-button--secondary" type="submit">{{ $runner->hasPassword() ? __('Update password') : __('Set password') }}</button>
                                </div>
                            </form>
                        </section>

                        @if ($identityLocked)
                            <section class="runner-card" aria-labelledby="runner-correction-title">
                                <h2 class="runner-heading" id="runner-correction-title">{{ __('Request identity correction') }}</h2>
                                <p class="runner-description">{{ __('Found a typo in your locked identity details? Submit a request and our admin team will review it.') }}</p>
                                <form class="runner-form" action="{{ route('runner.identity-correction.store') }}" method="POST">
                                    @csrf
                                    @include('site.runner.flow-fields')
                                    <div class="runner-fields">
                                        <div class="runner-field">
                                            <label for="corr-field">{{ __('Field to correct') }}</label>
                                            <select id="corr-field" name="field_name" required>
                                                <option value="first_name">{{ __('First name') }}</option>
                                                <option value="last_name">{{ __('Last name') }}</option>
                                                <option value="nationality">{{ __('Nationality') }}</option>
                                                <option value="gender">{{ __('Gender') }}</option>
                                                <option value="birth_date">{{ __('Date of birth') }}</option>
                                                <option value="id_type">{{ __('ID type') }}</option>
                                                <option value="id_number">{{ __('National ID / Passport') }}</option>
                                            </select>
                                        </div>
                                        <div class="runner-field">
                                            <label for="corr-value">{{ __('Requested correct value') }}</label>
                                            <input id="corr-value" name="requested_value" type="text" dir="auto" required maxlength="150">
                                        </div>
                                        <div class="runner-field" style="grid-column: 1 / -1;">
                                            <label for="corr-reason">{{ __('Reason') }}</label>
                                            <input id="corr-reason" name="reason" type="text" dir="auto" required minlength="5" maxlength="500" placeholder="{{ __('Explain briefly why this correction is needed') }}">
                                        </div>
                                    </div>
                                    <div class="runner-actions">
                                        <button class="runner-button runner-button--secondary" type="submit">{{ __('Submit correction request') }}</button>
                                    </div>
                                </form>

                                @if ($correctionRequests->isNotEmpty())
                                    <div style="margin-top:16px;border-top:1px solid #dce5e1;padding-top:12px;">
                                        <strong style="font-size:12px;">{{ __('Recent requests') }}</strong>
                                        <ul style="list-style:none;padding:0;margin:8px 0 0;display:grid;gap:8px;font-size:12px;">
                                            @foreach ($correctionRequests as $corr)
                                                <li style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;">
                                                    <span><strong>{{ __($corr->field_name) }}:</strong> {{ $corr->maskedValue($corr->requested_value) }}</span>
                                                    <span class="runner-correction-badge runner-correction-badge--{{ $corr->status }}">{{ __(ucfirst($corr->status)) }}</span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif
                            </section>
                        @endif
                    </div>
                </div>

                @unless ($onboarding)
                    <section class="runner-card runner-registrations" aria-labelledby="runner-registrations-title">
                        <h2 class="runner-heading" id="runner-registrations-title">{{ __('My registrations') }}</h2>

                        @if ($registrations->isEmpty())
                            <p class="runner-description">{{ __('Registrations made while signed in will appear here.') }}</p>
                            <a class="runner-text-link" href="{{ route('events.index') }}">{{ __('Browse events') }}</a>
                        @else
                            <ul class="runner-registration-list">
                                @foreach ($registrations as $registration)
                                    @php
                                        $registrationEvent = $registration->race?->event;
                                        $kitLabel = $registration->kitLabel();
                                        $paymentLabel = match ($registration->payment_status) {
                                            'paid' => __('Paid'),
                                            'failed' => __('Failed'),
                                            'refunded' => __('Refunded'),
                                            'pending' => __('Pending'),
                                            default => __(ucfirst($registration->payment_status)),
                                        };
                                    @endphp
                                    <li class="runner-registration">
                                        <div class="runner-registration-top">
                                            <div>
                                                <h3>{{ $registrationEvent?->translated('title') ?? $registration->race?->name ?? __('Event registration') }}</h3>
                                                <p>
                                                    @if ($registration->race?->distance_label)
                                                        {{ $registration->race->distance_label }} ·
                                                    @endif
                                                    {{ $kitLabel }}
                                                </p>
                                            </div>
                                            <span class="runner-payment-state{{ $registration->payment_status === 'paid' ? ' runner-payment-state--paid' : '' }}">{{ $paymentLabel }}</span>
                                        </div>
                                        <dl class="runner-registration-details">
                                            <div>
                                                <dt>{{ __('Runner name') }}</dt>
                                                <dd><bdi>{{ $registration->first_name }} {{ $registration->last_name }}</bdi></dd>
                                            </div>
                                            <div>
                                                <dt>{{ __('Registration reference') }}</dt>
                                                <dd><bdi>{{ $registration->registration_code }}</bdi></dd>
                                            </div>
                                            @if ($registration->payment_status === 'paid' && $registration->bib_number)
                                                <div>
                                                    <dt>{{ __('Race number') }}</dt>
                                                    <dd><bdi>{{ $registration->bib_number }}</bdi></dd>
                                                </div>
                                            @endif
                                        </dl>
                                    </li>
                                @endforeach
                            </ul>
                            @if ($registrations->hasPages())
                                <nav class="runner-actions runner-pagination" aria-label="{{ __('Registration pages') }}">
                                    @if ($registrations->previousPageUrl())
                                        <a class="runner-text-link" rel="prev" href="{{ $registrations->previousPageUrl() }}">{{ __('Previous page') }}</a>
                                    @endif
                                    @if ($registrations->nextPageUrl())
                                        <a class="runner-text-link" rel="next" href="{{ $registrations->nextPageUrl() }}">{{ __('Next page') }}</a>
                                    @endif
                                </nav>
                            @endif
                        @endif
                    </section>
                @endunless
            </div>
        </div>
    </main>
@endsection
