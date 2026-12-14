@extends('site.layout')
@section('title', __('Invitation required') . ' · KFS Runners')
@push('styles')<link rel="stylesheet" href="{{ asset('css/kfs-runner.css') }}">@endpush
@section('content')
<main class="runner-page"><div class="runner-shell"><section class="runner-card" style="max-width:620px;margin:auto">
    @if($eventName)<p class="runner-event-context">{{ $eventName }}</p>@endif
    <h1 class="runner-title">{{ __('Invitation required') }}</h1>
    <p class="runner-description">{{ __('Scan a valid unused invitation QR code to register. Each invitation is valid for one person only.') }}</p>
    <a class="runner-text-link" href="{{ route('events.index') }}">{{ __('Back to all events') }}</a>
</section></div></main>
@endsection
