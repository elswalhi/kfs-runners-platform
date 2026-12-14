@extends('admin.layout')
@section('title', __('New event invitations'))
@section('section', __('Events'))
@push('styles')
<style>
.invitation-grid {display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,260px),1fr));gap:18px}.invitation-card{padding:20px;text-align:center;overflow-wrap:anywhere}.invitation-card img{display:block;width:200px;max-width:100%;height:auto;margin:12px auto}.invitation-url{font-size:12px;word-break:break-all}.invitation-note{margin-bottom:24px}@media print{.stitch-sidebar,.stitch-topbar,.invitation-controls,.invitation-note{display:none!important}.stitch-main{margin:0!important}.invitation-card{break-inside:avoid;border:1px solid #ddd}}
</style>
@endpush
@section('content')
<div class="invitation-controls stitch-hero"><h1 class="stitch-hero-title">{{ __('New event invitations') }}</h1><div><button class="stitch-btn stitch-btn-primary" type="button" onclick="window.print()">{{ __('Print invitations') }}</button> <a class="stitch-btn stitch-btn-secondary" href="{{ route('admin.events.invitations.index', $event) }}">{{ __('Back to invitations') }}</a></div></div>
<p class="invitation-note">{{ __('Save or print these QR codes now. The links cannot be shown again after you leave this page.') }}</p>
<div class="invitation-grid">@foreach($invitations as $invitation)<article class="stitch-table-panel invitation-card"><strong>{{ $event->translated('title') }}</strong><div>{{ __('Invitation') }} #{{ $invitation['id'] }}</div><img src="{{ $invitation['qr'] }}" alt="{{ __('Invitation QR code') }} #{{ $invitation['id'] }}"><p class="invitation-url">{{ $invitation['url'] }}</p><a class="stitch-btn stitch-btn-secondary invitation-controls" href="{{ $invitation['qr'] }}" download="invitation-{{ $invitation['id'] }}.png">{{ __('Download QR') }}</a></article>@endforeach</div>
@endsection
