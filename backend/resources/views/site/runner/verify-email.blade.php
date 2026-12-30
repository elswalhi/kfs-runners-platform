@extends('site.layout')

@section('title', __('Verify email') . ' · KFS Runners')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/kfs-runner.css') }}">
@endpush

@section('content')
    <main class="runner-page runner-page--auth">
        <div class="runner-shell" style="max-width: 560px; margin: 0 auto;">
            <section class="runner-card runner-auth-card">
                <h1 class="runner-title">{{ __('Verify your email address') }}</h1>
                <p class="runner-description">
                    {{ __('We sent a verification link to') }} <bdi>{{ $runner->email }}</bdi>.
                    {{ __('Please open the link in your email to activate your account and continue.') }}
                </p>

                @include('site.runner.messages')

                <form class="runner-form" action="{{ route('runner.verification.resend') }}" method="POST">
                    @csrf
                    @include('site.runner.flow-fields')
                    <button class="runner-button" type="submit">{{ __('Resend verification email') }}</button>
                </form>

                <div class="runner-auth-links" style="margin-top:16px;">
                    <form action="{{ route('runner.logout') }}" method="POST">
                        @csrf
                        @include('site.runner.flow-fields')
                        <button class="runner-text-link" type="submit">{{ __('Sign out') }}</button>
                    </form>
                </div>
            </section>
        </div>
    </main>
@endsection
