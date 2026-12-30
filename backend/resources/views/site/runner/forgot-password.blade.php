@extends('site.layout')

@section('title', __('Forgot password') . ' · KFS Runners')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/kfs-runner.css') }}">
@endpush

@section('content')
    @php
        $contextParams = array_filter([
            'event' => $eventSlug,
            'race' => $raceSlug,
            'kit' => $kit,
            'return' => $returnToRegistration ? 'registration' : null,
        ]);
    @endphp
    <main class="runner-page runner-page--auth">
        <div class="runner-shell" style="max-width: 520px; margin: 0 auto;">
            <section class="runner-card runner-auth-card">
                <h1 class="runner-title">{{ __('Forgot your password?') }}</h1>
                <p class="runner-description">{{ __('Enter your email address and we’ll send you a link to set a new password.') }}</p>

                @include('site.runner.messages')

                <form class="runner-form" action="{{ route('runner.password.email') }}" method="POST">
                    @csrf
                    @include('site.runner.flow-fields')
                    <div class="runner-field">
                        <label for="forgot-email">{{ __('Email address') }}</label>
                        <input id="forgot-email" name="email" type="email" dir="ltr" value="{{ old('email') }}" required autocomplete="email">
                    </div>
                    <button class="runner-button" type="submit">{{ __('Send reset link') }}</button>
                </form>

                <div class="runner-auth-links" style="margin-top:16px;">
                    <a class="runner-text-link" href="{{ route('runner.login', $contextParams) }}">{{ __('Back to log in') }}</a>
                </div>
            </section>
        </div>
    </main>
@endsection
