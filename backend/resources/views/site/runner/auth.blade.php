@extends('site.layout')

@section('title', __('Runner account') . ' · KFS Runners')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/kfs-runner.css') }}">
    <style>
        .runner-auth-tabs { display: flex; gap: 8px; margin-bottom: 18px; border-bottom: 1px solid #dce5e1; padding-bottom: 10px; }
        .runner-auth-tab { flex: 1; padding: 9px 12px; border: 1px solid #dce5e1; border-radius: 8px; background: #f4f7f5; color: #203d39; font-weight: 700; font-size: 13px; cursor: pointer; text-align: center; }
        .runner-auth-tab.is-active { background: #064b3e; color: #fff; border-color: #064b3e; }
        html.dark .runner-auth-tab { background: #182823; color: #dce7e1; border-color: #273f35; }
        html.dark .runner-auth-tab.is-active { background: #10b981; color: #062119; border-color: #10b981; }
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
        $signInUrl = route('runner.login', $contextParams);
        $activeMode = request('mode') === 'otp' ? 'otp' : 'password';
    @endphp

    <main class="runner-page runner-page--auth">
        <div class="runner-shell runner-auth">
            <section class="runner-card runner-auth-card" aria-labelledby="runner-auth-title">
                @if ($event)
                    <p class="runner-event-context">{{ $event->translated('title') }}</p>
                @endif

                @if ($challengeEmail)
                    <h1 id="runner-auth-title" class="runner-title">{{ __('Check your email') }}</h1>
                    <p id="runner-code-help" class="runner-description">
                        {{ __('Enter the 6-digit sign-in code for') }} <bdi>{{ $challengeEmail }}</bdi>.
                        {{ __('The code expires after 10 minutes.') }}
                    </p>
                @else
                    <h1 id="runner-auth-title" class="runner-title">{{ __('Log in to your runner account') }}</h1>
                    <p class="runner-description">{{ __('Sign in with your password or request a one-time email code.') }}</p>
                @endif

                @include('site.runner.messages')

                @if ($challengeEmail)
                    <form class="runner-form" action="{{ route('runner.code.verify') }}" method="POST">
                        @csrf
                        @include('site.runner.flow-fields')
                        <div class="runner-field">
                            <label for="runner-code">{{ __('Sign-in code') }}</label>
                            <input id="runner-code" class="runner-code" name="code" type="text" dir="ltr"
                                inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9٠-٩۰-۹]{6}"
                                aria-describedby="runner-code-help" @if ($errors->has('code')) aria-invalid="true" @endif required>
                        </div>
                        <button class="runner-button" type="submit">{{ __('Verify and continue') }}</button>
                    </form>

                    <div class="runner-auth-links">
                        <a class="runner-text-link" href="{{ $signInUrl }}">{{ __('Use a different email') }}</a>
                        <form action="{{ route('runner.code.send') }}" method="POST">
                            @csrf
                            @include('site.runner.flow-fields')
                            <button class="runner-text-link" type="submit" @if ($resendAt) data-resend-seconds="{{ max(0, $resendAt->timestamp - now()->timestamp) }}" data-resend-wait="{{ __('Resend in :seconds s', ['seconds' => '{seconds}']) }}" @endif>
                                {{ __('Resend code') }}
                            </button>
                        </form>
                    </div>
                @else
                    <div class="runner-auth-tabs" role="tablist" aria-label="{{ __('Sign in method') }}">
                        <button type="button" class="runner-auth-tab {{ $activeMode === 'password' ? 'is-active' : '' }}" data-auth-tab="password" role="tab" aria-selected="{{ $activeMode === 'password' ? 'true' : 'false' }}">
                            {{ __('Password') }}
                        </button>
                        <button type="button" class="runner-auth-tab {{ $activeMode === 'otp' ? 'is-active' : '' }}" data-auth-tab="otp" role="tab" aria-selected="{{ $activeMode === 'otp' ? 'true' : 'false' }}">
                            {{ __('Email code (OTP)') }}
                        </button>
                    </div>

                    <form class="runner-form" data-auth-panel="password" action="{{ route('runner.login.password') }}" method="POST" @if ($activeMode !== 'password') hidden @endif>
                        @csrf
                        @include('site.runner.flow-fields')
                        <div class="runner-field">
                            <label for="runner-login-email">{{ __('Email address') }}</label>
                            <input id="runner-login-email" name="email" type="email" dir="ltr" value="{{ old('email') }}"
                                autocomplete="email" maxlength="190" spellcheck="false"
                                @if ($errors->has('email')) aria-invalid="true" @endif required>
                        </div>
                        <div class="runner-field">
                            <label for="runner-login-password">{{ __('Password') }}</label>
                            <input id="runner-login-password" name="password" type="password" dir="ltr"
                                autocomplete="current-password" required>
                        </div>
                        <div style="display:flex;justify-content:space-between;align-items:center;font-size:12px;">
                            <label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;">
                                <input type="checkbox" name="remember" value="1">
                                <span>{{ __('Remember me') }}</span>
                            </label>
                            <a class="runner-text-link" href="{{ route('runner.password.request', $contextParams) }}">{{ __('Forgot password?') }}</a>
                        </div>
                        <button class="runner-button" type="submit">{{ __('Log in') }}</button>
                    </form>

                    <form class="runner-form" data-auth-panel="otp" action="{{ route('runner.code.send') }}" method="POST" @if ($activeMode !== 'otp') hidden @endif>
                        @csrf
                        @include('site.runner.flow-fields')
                        <div class="runner-field">
                            <label for="runner-email">{{ __('Email address') }}</label>
                            <input id="runner-email" name="email" type="email" dir="ltr" value="{{ old('email') }}"
                                autocomplete="email" maxlength="190" spellcheck="false"
                                @if ($errors->has('email')) aria-invalid="true" @endif required>
                        </div>
                        <button class="runner-button" type="submit">{{ __('Send sign-in code') }}</button>
                    </form>

                    <div class="runner-auth-links" style="margin-top:14px;">
                        <a class="runner-text-link" href="{{ route('runner.signup', $contextParams) }}">{{ __('New runner? Create an account') }}</a>
                    </div>
                @endif

                @if ($returnUrl)
                    <div class="runner-auth-guest">
                        <a class="runner-button runner-button--secondary" href="{{ $returnUrl }}">{{ __('Continue as guest') }}</a>
                    </div>
                @endif
            </section>
            <div class="runner-auth-photo" aria-hidden="true"></div>
        </div>
    </main>
@endsection

@push('scripts')
    <script>
        (() => {
            const tabs = document.querySelectorAll('[data-auth-tab]');
            const panels = document.querySelectorAll('[data-auth-panel]');
            tabs.forEach(tab => {
                tab.addEventListener('click', () => {
                    const target = tab.dataset.authTab;
                    tabs.forEach(t => {
                        const active = t === tab;
                        t.classList.toggle('is-active', active);
                        t.setAttribute('aria-selected', String(active));
                    });
                    panels.forEach(p => {
                        p.hidden = p.dataset.authPanel !== target;
                    });
                });
            });

            const button = document.querySelector('[data-resend-seconds]');
            if (button) {
                const label = button.textContent.trim();
                const readyAt = performance.now() + Number(button.dataset.resendSeconds) * 1000;
                function updateResend() {
                    const seconds = Math.ceil((readyAt - performance.now()) / 1000);
                    button.disabled = seconds > 0;
                    button.textContent = seconds > 0
                        ? button.dataset.resendWait.replace('{seconds}', seconds)
                        : label;
                    if (seconds > 0) window.setTimeout(updateResend, 1000);
                }
                updateResend();
            }
        })();
    </script>
@endpush
