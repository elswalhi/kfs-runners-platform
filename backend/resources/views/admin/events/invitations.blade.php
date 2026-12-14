@extends('admin.layout')
@section('title', __('Event invitations') . ' · ' . $event->translated('title'))
@section('section', __('Events'))
@section('content')
<div class="stitch-hero"><div><h1 class="stitch-hero-title">{{ __('Event invitations') }}</h1><p>{{ $event->translated('title') }}</p></div><a class="stitch-btn stitch-btn-secondary" href="{{ route('admin.events.configure', $event) }}">{{ __('Back to event settings') }}</a></div>
<section class="stitch-table-panel" style="padding:24px;margin-bottom:24px">
    <h2>{{ __('Create invitations') }}</h2>
    <p>{{ __('Each invitation can be used to register one person once. Save or print the QR codes immediately; the links cannot be shown again.') }}</p>
    <form method="POST" action="{{ route('admin.events.invitations.store', $event) }}" style="display:flex;gap:12px;align-items:end;flex-wrap:wrap;margin-top:16px">@csrf
        <label>{{ __('Number of invitations') }} <input class="stitch-input" name="count" type="number" min="1" max="50" value="1" required></label>
        <button class="stitch-btn stitch-btn-primary" type="submit">{{ __('Create QR invitations') }}</button>
    </form>
</section>
<section class="stitch-table-panel"><div class="stitch-table-scroll"><table class="stitch-table">
    <thead><tr><th>{{ __('Invitation') }}</th><th>{{ __('Status') }}</th><th>{{ __('Registration reference') }}</th><th>{{ __('Created') }}</th><th>{{ __('Action') }}</th></tr></thead>
    <tbody>@forelse($invitations as $invitation)<tr><td>#{{ $invitation->id }}</td><td>{{ $invitation->used_at ? __('Used') : ($invitation->revoked_at ? __('Revoked') : __('Available')) }}</td><td>{{ $invitation->registration?->registration_code ?? '—' }}</td><td>{{ $invitation->created_at->format('d M Y, H:i') }}</td><td>@if(! $invitation->used_at && ! $invitation->revoked_at)<form method="POST" action="{{ route('admin.events.invitations.revoke', [$event, $invitation]) }}" onsubmit="return confirm(@js(__('Revoke this invitation?'))) ">@csrf @method('PATCH')<button class="stitch-btn stitch-btn-secondary">{{ __('Revoke') }}</button></form>@endif</td></tr>@empty<tr><td colspan="5">{{ __('No invitations yet.') }}</td></tr>@endforelse</tbody>
</table></div><div class="stitch-pagination-wrap">{{ $invitations->links() }}</div></section>
@endsection
