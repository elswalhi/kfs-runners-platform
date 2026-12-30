@extends('site.layout')

@section('title', __('Create runner account') . ' · KFS Runners')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/kfs-runner.css') }}">
    <style>
        .runner-signup-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
        .runner-signup-grid .runner-span-2 { grid-column: 1 / -1; }
        .runner-phone-row { display: grid; grid-template-columns: 155px minmax(0, 1fr); gap: 8px; }
        .runner-warning-box { background: #fff8eb; border: 1px solid #f5d08a; color: #7a4b00; border-radius: 8px; padding: 12px 14px; font-size: 13px; line-height: 1.6; margin-bottom: 16px; }
        html.dark .runner-warning-box { background: #2c220f; border-color: #6b4e16; color: #fde68a; }
        .runner-field-error { color: #b81420; font-size: 12px; font-weight: 600; margin-top: 4px; display: block; }
        @media (max-width: 640px) {
            .runner-signup-grid { grid-template-columns: 1fr; }
            .runner-phone-row { grid-template-columns: 125px minmax(0, 1fr); }
        }
    </style>
@endpush

@section('content')
    @php
        $contextParams = array_filter([
            'event' => $eventSlug,
            'race' => $raceSlug,
            'kit' => $kit,
            'return' => $returnToRegistration ? 'registration' : null,
        ]);
        $isAr = app()->getLocale() === 'ar';
    @endphp
    <main class="runner-page runner-page--auth">
        <div class="runner-shell" style="max-width: 780px; margin: 0 auto;">
            <section class="runner-card runner-auth-card" aria-labelledby="runner-signup-title">
                @if ($event)
                    <p class="runner-event-context">{{ $event->translated('title') }}</p>
                @endif
                <h1 id="runner-signup-title" class="runner-title">{{ __('Create your runner account') }}</h1>
                <p class="runner-description">{{ __('Save your verified runner details once and register faster for every KFS Runners event.') }}</p>

                <div class="runner-warning-box" role="note">
                    <strong>{{ __('Important:') }}</strong>
                    {{ __('Your identity details (name, nationality, gender, date of birth, and ID/passport) cannot be casually changed after registration. Changes require an admin-reviewed correction request.') }}
                </div>

                @include('site.runner.messages')

                <form class="runner-form" action="{{ route('runner.signup.store') }}" method="POST" novalidate>
                    @csrf
                    @include('site.runner.flow-fields')

                    <div class="runner-signup-grid">
                        <div class="runner-field">
                            <label for="signup-first-name">{{ __('First name') }} *</label>
                            <input id="signup-first-name" name="first_name" type="text" dir="auto" required maxlength="100"
                                autocomplete="given-name" value="{{ old('first_name') }}"
                                @if ($errors->has('first_name')) aria-invalid="true" @endif>
                            @error('first_name')<span class="runner-field-error">{{ $message }}</span>@enderror
                        </div>

                        <div class="runner-field">
                            <label for="signup-last-name">{{ __('Last name') }} *</label>
                            <input id="signup-last-name" name="last_name" type="text" dir="auto" required maxlength="100"
                                autocomplete="family-name" value="{{ old('last_name') }}"
                                @if ($errors->has('last_name')) aria-invalid="true" @endif>
                            @error('last_name')<span class="runner-field-error">{{ $message }}</span>@enderror
                        </div>

                        <div class="runner-field runner-span-2">
                            <label for="signup-email">{{ __('Email address') }} *</label>
                            <input id="signup-email" name="email" type="email" dir="ltr" required maxlength="190"
                                autocomplete="email" value="{{ old('email') }}"
                                @if ($errors->has('email')) aria-invalid="true" @endif>
                            @error('email')<span class="runner-field-error">{{ $message }}</span>@enderror
                        </div>

                        <div class="runner-field runner-span-2">
                            <label for="signup-phone">{{ __('Mobile number') }} *</label>
                            <div class="runner-phone-row">
                                <select id="signup-phone-code" name="phone_country_code" aria-label="{{ __('Country code') }}" dir="ltr">
                                    @foreach ($dialCodes as $code => $label)
                                        <option value="{{ $code }}" @selected(old('phone_country_code', '+20') === $code)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <input id="signup-phone" name="phone" type="tel" dir="ltr" required maxlength="32"
                                    autocomplete="tel-national" value="{{ old('phone') }}" placeholder="01012345678"
                                    @if ($errors->has('phone')) aria-invalid="true" @endif>
                            </div>
                            @error('phone_country_code')<span class="runner-field-error">{{ $message }}</span>@enderror
                            @error('phone')<span class="runner-field-error">{{ $message }}</span>@enderror
                        </div>

                        <div class="runner-field">
                            <label for="signup-nationality">{{ __('Nationality') }} *</label>
                            <select id="signup-nationality" name="nationality" required>
                                @foreach ($countries as $iso => $info)
                                    <option value="{{ $iso }}" @selected(old('nationality', 'EG') === $iso)>{{ $isAr ? $info['ar'] : $info['en'] }}</option>
                                @endforeach
                            </select>
                            @error('nationality')<span class="runner-field-error">{{ $message }}</span>@enderror
                        </div>

                        <div class="runner-field">
                            <label for="signup-residence">{{ __('Country of residence') }}</label>
                            <select id="signup-residence" name="country_of_residence">
                                @foreach ($countries as $iso => $info)
                                    <option value="{{ $iso }}" @selected(old('country_of_residence', old('nationality', 'EG')) === $iso)>{{ $isAr ? $info['ar'] : $info['en'] }}</option>
                                @endforeach
                            </select>
                            @error('country_of_residence')<span class="runner-field-error">{{ $message }}</span>@enderror
                        </div>

                        <div class="runner-field">
                            <label for="signup-gender">{{ __('Gender') }} *</label>
                            <select id="signup-gender" name="gender" required @if ($errors->has('gender')) aria-invalid="true" @endif>
                                <option value="">{{ __('Choose gender') }}</option>
                                <option value="male" @selected(old('gender') === 'male')>{{ __('Male') }}</option>
                                <option value="female" @selected(old('gender') === 'female')>{{ __('Female') }}</option>
                            </select>
                            @error('gender')<span class="runner-field-error">{{ $message }}</span>@enderror
                        </div>

                        <div class="runner-field">
                            <label for="signup-birth-date">{{ __('Date of birth') }} *</label>
                            <input id="signup-birth-date" name="birth_date" type="date" dir="ltr" required
                                max="{{ today()->subDay()->toDateString() }}" value="{{ old('birth_date') }}"
                                autocomplete="bday" @if ($errors->has('birth_date')) aria-invalid="true" @endif>
                            @error('birth_date')<span class="runner-field-error">{{ $message }}</span>@enderror
                        </div>

                        <div class="runner-field">
                            <label for="signup-id-type">{{ __('ID type') }} *</label>
                            <select id="signup-id-type" name="id_type" required>
                                <option value="national_id" @selected(old('id_type', 'national_id') === 'national_id')>{{ __('National ID') }}</option>
                                <option value="passport" @selected(old('id_type') === 'passport')>{{ __('Passport') }}</option>
                            </select>
                            @error('id_type')<span class="runner-field-error">{{ $message }}</span>@enderror
                        </div>

                        <div class="runner-field">
                            <label for="signup-id-number">{{ __('National ID / Passport') }} *</label>
                            <input id="signup-id-number" name="id_number" type="text" dir="ltr" required maxlength="100"
                                autocomplete="off" @if ($errors->has('id_number')) aria-invalid="true" @endif>
                            <small id="signup-id-hint" style="color:#617371;font-size:11px;">
                                {{ __('For Egyptian National ID: 14 digits starting with 2 or 3.') }}
                            </small>
                            @error('id_number')<span class="runner-field-error">{{ $message }}</span>@enderror
                        </div>

                        <div class="runner-field">
                            <label for="signup-password">{{ __('Password') }} *</label>
                            <input id="signup-password" name="password" type="password" dir="ltr" required minlength="8"
                                autocomplete="new-password" @if ($errors->has('password')) aria-invalid="true" @endif>
                            @error('password')<span class="runner-field-error">{{ $message }}</span>@enderror
                        </div>

                        <div class="runner-field">
                            <label for="signup-password-confirmation">{{ __('Confirm password') }} *</label>
                            <input id="signup-password-confirmation" name="password_confirmation" type="password" dir="ltr" required minlength="8"
                                autocomplete="new-password">
                        </div>
                    </div>

                    <button class="runner-button" type="submit">{{ __('Create account') }}</button>
                </form>

                <div class="runner-auth-links" style="margin-top:16px;">
                    <a class="runner-text-link" href="{{ route('runner.login', $contextParams) }}">{{ __('Already have an account? Log in') }}</a>
                    @if ($returnUrl)
                        <a class="runner-text-link" href="{{ $returnUrl }}">{{ __('Continue as guest') }}</a>
                    @endif
                </div>
            </section>
        </div>
    </main>
@endsection

@push('scripts')
<script>
    (() => {
        const nat = document.getElementById('signup-nationality');
        const idType = document.getElementById('signup-id-type');
        const hint = document.getElementById('signup-id-hint');
        if (!nat || !idType || !hint) return;
        const msgEg = @json(__('For Egyptian National ID: 14 digits starting with 2 or 3.'));
        const msgPassport = @json(__('Enter 5 to 20 letters or digits matching your passport.'));
        const msgIntl = @json(__('Enter 4 to 30 letters or digits matching your ID document.'));
        function refreshHint() {
            if (nat.value === 'EG' && idType.value === 'national_id') hint.textContent = msgEg;
            else if (idType.value === 'passport') hint.textContent = msgPassport;
            else hint.textContent = msgIntl;
        }
        nat.addEventListener('change', refreshHint);
        idType.addEventListener('change', refreshHint);
        refreshHint();
    })();
</script>
@endpush
