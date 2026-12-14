@extends('admin.layout')
@section('title', __('Race day staff') . ' · KFS Runners')
@section('section', __('Race day staff'))
@section('content')
<div class="stitch-hero"><div><span class="stitch-eyebrow">{{ __('ACCESS') }}</span><h1>{{ __('Staff & permissions') }}</h1><p>{{ __('Event managers and race day staff are restricted to assigned events. Finance and store managers have access to their respective sections.') }}</p></div></div>
<section class="stitch-panel" style="margin-bottom:20px">
<h2>{{ __('Add staff account') }}</h2>
<form method="POST" action="{{ route('admin.staff.store') }}" style="display:grid;gap:12px">@csrf
<label>{{ __('Name') }}<input class="stitch-input" name="name" value="{{ old('name') }}" required maxlength="150" style="width:100%"></label>
<label>{{ __('Email') }}<input class="stitch-input" name="email" value="{{ old('email') }}" type="email" required maxlength="190" style="width:100%"></label>
<label>{{ __('Password') }}<input class="stitch-input" name="password" type="password" required minlength="12" maxlength="255" autocomplete="new-password" style="width:100%"><small>{{ __('At least 12 characters.') }}</small></label>
<label>{{ __('Role') }}<select class="stitch-select" name="role" style="width:100%"><option value="volunteer">{{ __('Race day staff') }}</option><option value="event_manager">{{ __('Event manager') }}</option><option value="finance">{{ __('Finance') }}</option><option value="store_manager">{{ __('Store manager') }}</option></select></label>
<fieldset><legend>{{ __('Assigned events') }}</legend><small>{{ __('Required for event managers and race day staff.') }}</small>@foreach($events as $event)<label style="display:block"><input type="checkbox" name="events[]" value="{{ $event->id }}" @checked(in_array($event->id, old('events', [])))> {{ $event->translated('title') }}</label>@endforeach</fieldset>
<button class="stitch-btn stitch-btn-primary" type="submit">{{ __('Create staff account') }}</button>
</form></section>
@forelse($staff as $member)
<section class="stitch-panel" style="margin-bottom:12px"><h2>{{ $member->name }}</h2><p>{{ $member->email }} · {{ __(str_replace('_', ' ', ucfirst($member->role))) }}</p>
<form method="POST" action="{{ route('admin.staff.update', $member) }}">@csrf @method('PUT')
<fieldset><legend>{{ __('Assigned events') }}</legend>@foreach($events as $event)<label style="display:block"><input type="checkbox" name="events[]" value="{{ $event->id }}" @checked($member->raceDayEvents->contains('id', $event->id))> {{ $event->translated('title') }}</label>@endforeach</fieldset>
<button class="stitch-btn stitch-btn-secondary" type="submit">{{ __('Save access') }}</button></form></section>
@empty<p>{{ __('No race day staff yet.') }}</p>@endforelse
@endsection
