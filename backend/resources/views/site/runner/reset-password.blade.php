@extends('site.layout')

@section('title', __('Reset password') . ' · KFS Runners')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/kfs-runner.css') }}">
@endpush

@section('content')
    <main class="runner-page runner-page--auth">
        <div class="runner-shell" style="max-width: 520px; margin: 0 auto;">
            <section class="runner-card runner-auth-card">
                <h1 class="runner-title">{{ __('Set a new password') }}</h1>
                <p class="runner-description">{{ __('Choose a strong password of at least 8 characters.') }}</p>

                @include('site.runner.messages')

                <form class="runner-form" action="{{ route('runner.password.update') }}" method="POST">
                    @csrf
                    @include('site.runner.flow-fields')
                    <input type="hidden" name="token" value="{{ $token }}">
                    <div class="runner-field">
                        <label for="reset-email">{{ __('Email address') }}</label>
                        <input id="reset-email" name="email" type="email" dir="ltr" value="{{ old('email', $email) }}" required autocomplete="email">
                    </div>
                    <div class="runner-field">
                        <label for="reset-password">{{ __('New password') }}</label>
                        <input id="reset-password" name="password" type="password" dir="ltr" required minlength="8" autocomplete="new-password">
                    </div>
                    <div class="runner-field">
                        <label for="reset-password-confirmation">{{ __('Confirm password') }}</label>
                        <input id="reset-password-confirmation" name="password_confirmation" type="password" dir="ltr" required minlength="8" autocomplete="new-password">
                    </div>
                    <button class="runner-button" type="submit">{{ __('Reset password') }}</button>
                </form>
            </section>
        </div>
    </main>
@endsection
