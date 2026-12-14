@extends('admin.layout')
@section('title', __('Events') . ' · KFS Runners Admin')
@section('section', __('Events'))
@push('styles')
<link rel="stylesheet" href="{{ asset('css/kfs-admin-events.css') }}">
<style>
.event-browser-tools {display:flex;gap:12px;flex-wrap:wrap;margin:24px 0}.event-browser-tools input {flex:1;min-width:220px;padding:11px;border:1px solid #d5e4de;border-radius:8px}.event-browser-tools select {padding:10px;border:1px solid #d5e4de;border-radius:8px;background:white}.event-browser-card .event-admin-cover img {height:180px;object-fit:cover;width:100%}.event-browser-card .event-admin-card-body {display:flex;flex-direction:column;gap:12px}.event-browser-card .event-admin-card-body h2 {margin:0}.event-browser-card .event-admin-actions {display:flex;gap:8px;flex-wrap:wrap}.event-browser-empty {padding:32px;background:white;border-radius:12px}
</style>
@endpush
@section('content')
<div class="stitch-hero event-admin-hero">
 <div class="stitch-hero-copy"><span class="stitch-eyebrow">{{ __('EVENT MANAGEMENT') }}</span><h1>{{ __('Events') }}</h1><p>{{ __('Manage multiple races and configure each event independently.') }}</p></div>
 @if(auth()->user()->role === 'admin')<a href="{{ route('admin.events.create') }}" class="stitch-btn stitch-btn-primary">＋ {{ __('Create event') }}</a>@endif
</div>
@if (session('success')) <div class="event-admin-flash success" role="status">{{ session('success') }}</div> @endif
@if ($errors->any()) <div class="event-admin-flash error" role="alert">{{ $errors->first() }}</div> @endif
<div class="event-admin-stats">
 <article><span>{{ __('Current events') }}</span><strong>{{ $currentEvents->count() }}</strong></article>
 <article><span>{{ __('Registrations') }}</span><strong>{{ number_format($currentRegistrationCount) }}</strong><small>{{ __('Across current events') }}</small></article>
 <article><span>{{ __('Next event') }}</span><strong>{{ $nextEvent?->starts_at?->format('d M Y') ?? __('Not scheduled') }}</strong><small>{{ $nextEvent?->translated('title') }}</small></article>
</div>
<div class="event-browser-tools">
 <input type="search" id="event-search" aria-label="{{ __('Search events') }}" placeholder="{{ __('Search events') }}">
 <select id="event-filter" aria-label="{{ __('Filter events') }}"><option value="all">{{ __('All events') }}</option><option value="open">{{ __('Registration open') }}</option><option value="draft">{{ __('Draft') }}</option><option value="past">{{ __('Past events') }}</option></select>
</div>
<div class="event-admin-grid" id="event-list">
 @forelse($events as $event)
 @php($eventState = $event->registration_enabled ? 'open' : ($event->is_current || ! $event->is_published ? 'draft' : 'past'))
 <article class="event-admin-card event-browser-card" data-event-name="{{ mb_strtolower($event->translated('title')) }}" data-event-state="{{ $eventState }}">
  <div class="event-admin-cover"><img src="{{ $event->coverPhoto?->adminUrl() ?? asset('images/kfs-runners-hero.png') }}" alt="" loading="lazy"><span class="event-admin-year">{{ $event->event_year }}</span><span class="event-admin-status {{ $eventState === 'open' ? 'published' : 'draft' }}">{{ $eventState === 'open' ? __('Registration open') : ($eventState === 'draft' ? __('Draft') : __('Past event')) }}</span></div>
  <div class="event-admin-card-body"><h2>{{ $event->translated('title') }}</h2><p>{{ $event->starts_at?->format('d M Y · H:i') ?? __('Date not set') }} · {{ $event->translated('location') ?: __('Location not set') }}</p><div class="event-admin-meta"><span>{{ $event->registrations_count }} {{ __('registrations') }}</span><span>{{ $event->races_count }} {{ __('distances') }}</span><span>{{ $event->invitation_required ? __('Invitation only') : ($event->free_registration ? __('Free') : ($event->payments_enabled ? __('Paid') : __('Payments disabled'))) }}</span></div>
   <div class="event-admin-actions"><a class="stitch-btn stitch-btn-primary" href="{{ route('admin.events.configure', $event) }}">{{ __('Manage event') }} →</a><a class="stitch-btn stitch-btn-secondary" href="{{ route('admin.events.edit', $event) }}">{{ __('Edit details & photos') }}</a>@if($event->invitation_required)<a class="stitch-btn stitch-btn-secondary" href="{{ route('admin.events.invitations.index', $event) }}">{{ __('Manage invitations') }}</a>@endif</div>
   @if($event->is_published)<a class="event-admin-view" href="{{ route('events.show', $event->slug) }}" target="_blank" rel="noopener noreferrer">{{ __('View page') }} ↗</a>@endif
   @if(auth()->user()->role === 'admin')<form method="POST" action="{{ route('admin.events.destroy', $event) }}" onsubmit="return confirm(@js(__('Delete this event and its uploaded photos?')))" >@csrf @method('DELETE')<button class="event-admin-delete" type="submit">{{ __('Delete event') }}</button></form>@endif
  </div>
 </article>
 @empty <div class="event-browser-empty">{{ __('No events have been added yet.') }}</div> @endforelse
</div>
<p id="no-matching-events" class="event-browser-empty" hidden>{{ __('No events match your search.') }}</p>
<script>
(() => { const search = document.getElementById('event-search'), filter = document.getElementById('event-filter'), cards = [...document.querySelectorAll('[data-event-name]')], empty = document.getElementById('no-matching-events'); function update() { let count = 0; cards.forEach(card => { const show = card.dataset.eventName.includes(search.value.trim().toLocaleLowerCase()) && (filter.value === 'all' || card.dataset.eventState === filter.value); card.hidden = !show; if (show) count++; }); empty.hidden = count > 0 || cards.length === 0; } search.addEventListener('input', update); filter.addEventListener('change', update); })();
</script>
@endsection
