@extends('admin.layout')

@section('title', 'Registrations · KFS Runners Race Control')
@section('section', 'Registrations')

@section('content')
<!-- Hero Header -->
<div class="stitch-hero">
    <div class="stitch-hero-info">
        <div class="stitch-eyebrow">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            <span>PARTICIPANT MANAGEMENT</span>
        </div>
        <h1 class="stitch-hero-title">Race <span>Registrations</span></h1>
        <p class="stitch-hero-desc">Search runners, filter payment statuses, download documents, and manage event rosters.</p>
        <small style="display:block;margin-top:7px;color:var(--st-text-muted);">
            {{ __('Age and age groups are calculated using each event’s race day.') }}
        </small>
    </div>
    <div class="stitch-hero-actions">
        @if(auth()->user()->role === 'admin')<form id="qr-reminder-form" method="POST" action="{{ route('admin.registrations.send-qr-reminders') }}" onsubmit="const n=document.querySelectorAll('[form=qr-reminder-form]:checked').length; return confirm(n ? @js(__('Send QR reminders to selected eligible runners?')) : @js(__('Send QR reminders to all eligible paid runners in the stated scope?'))) ">
            @csrf
            @if(request()->filled('event_id'))<input type="hidden" name="event_id" value="{{ request('event_id') }}">@endif
            <button type="submit" class="stitch-btn stitch-btn-secondary" @disabled($paidRunnerCount === 0)>
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-10 6L2 7"/></svg>
                <span id="reminder-label" data-all="{{ __('Send QR reminder to all paid runners') }} ({{ $paidRunnerCount }})" data-selected="{{ __('Send QR reminder to selected runners') }}">{{ __('Send QR reminder to all paid runners') }} ({{ $paidRunnerCount }})</span>
            </button>
            <small style="display:block;max-width:300px;margin-top:6px;color:var(--st-text-muted);font-size:10px;line-height:1.45;">{{ request()->filled('event_id') ? __('Select runners below or send to all eligible paid runners in this event. Other filters do not apply.') : __('Select runners below or send to all eligible paid runners across all events. Other filters do not apply.') }}</small>
        </form>@endif
        @if(auth()->user()->role === 'admin')<a href="{{ route('admin.age-groups') }}" class="stitch-btn stitch-btn-secondary">
            <span>{{ __('Manage age groups') }}</span>
        </a>@endif
        <a href="{{ route('admin.registrations.export', request()->query()) }}" class="stitch-btn stitch-btn-secondary">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
            <span>Export CSV</span>
        </a>
        @if(auth()->user()->role === 'admin')<a href="{{ route('admin.team-import') }}" class="stitch-btn stitch-btn-primary">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/></svg>
            <span>Import Team Excel</span>
        </a>@endif
    </div>
</div>

<!-- Main Table Container -->
<div class="stitch-table-panel">
    <!-- Filter Toolbar -->
    <form class="stitch-filter-bar" method="GET" action="{{ route('admin.registrations') }}">
        <div class="stitch-search-wrapper">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" x2="16.65" y1="21" y2="16.65"/></svg>
            <input type="search" class="stitch-input" name="search" value="{{ request('search') }}" placeholder="Search by name, email, phone or reference code...">
        </div>

        <select name="payment_status" class="stitch-select">
            <option value="all">All payment statuses</option>
            @foreach(['pending' => 'Pending', 'paid' => 'Paid', 'failed' => 'Failed', 'refunded' => 'Refunded'] as $val => $label)
                <option value="{{ $val }}" @selected(request('payment_status') === $val)>{{ $label }}</option>
            @endforeach
        </select>

        <select name="event_id" class="stitch-select">
            <option value="">{{ __('All events') }}</option>
            @foreach($events as $event)
                <option value="{{ $event->id }}" @selected((string) request('event_id') === (string) $event->id)>{{ $event->title }}</option>
            @endforeach
        </select>

        <select name="race_id" class="stitch-select">
            <option value="">All race distances</option>
            @foreach($races as $race)
                <option value="{{ $race->id }}" @selected((string) request('race_id') === (string) $race->id)>{{ $race->event?->title ? $race->event->title . ' · ' : '' }}{{ $race->distance_label }} · {{ $race->name }}</option>
            @endforeach
        </select>

        <select name="age_group_id" class="stitch-select">
            <option value="">{{ __('All age groups') }}</option>
            @foreach($ageGroups as $ageGroup)
                <option value="{{ $ageGroup->id }}" @selected((string) request('age_group_id') === (string) $ageGroup->id)>
                    {{ $ageGroup->name }} · {{ $ageGroup->min_age }}–{{ $ageGroup->max_age }}
                </option>
            @endforeach
        </select>

        <button type="submit" class="stitch-btn stitch-btn-secondary" style="height: 42px;">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
            <span>Filter</span>
        </button>

        @if(request()->hasAny(['search', 'payment_status', 'event_id', 'race_id', 'age_group_id']))
            <a href="{{ route('admin.registrations') }}" class="stitch-btn stitch-btn-secondary" style="height: 42px; color: #ef4444;" title="Reset filters">
                <span>Reset</span>
            </a>
        @endif
    </form>

    <!-- Table -->
    <div class="stitch-table-scroll">
        <table class="stitch-table">
            <thead>
                <tr>
                    <th scope="col">{{ __('Select') }}</th>
                    <th>Bib #</th>
                    <th>{{ __('Age / Age group') }}</th>
                    <th>Reference</th>
                    <th>Runner</th>
                    <th>{{ __('Event') }}</th>
                    <th>Distance & Category</th>
                    <th>Package & Kit</th>
                    <th>Club / Team</th>
                    <th>Payment</th>
                    <th>Date</th>
                    <th style="text-align: right;">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($registrations as $item)
                    <tr>
                        <td>@if(auth()->user()->role === 'admin')<input type="checkbox" form="qr-reminder-form" name="registration_ids[]" value="{{ $item->id }}" aria-label="{{ __('Select') }} {{ $item->first_name }} {{ $item->last_name }}" @disabled($item->payment_status !== 'paid' || ! $item->bib_number)>@endif</td>
                        <td><span class="stitch-code-badge">{{ $item->bib_number ? '#'.$item->bib_number : '—' }}</span></td>
                        <td>
                            <strong>{{ $item->age_on_race_day ?? '—' }}</strong>
                            @if($item->age_on_race_day !== null)
                                <small style="display:block;color:var(--st-text-muted);">{{ __('years') }}</small>
                                <span class="stitch-distance-chip" style="display:inline-flex;margin-top:4px;">
                                    {{ $item->age_group_name ?? __('No age group') }}
                                </span>
                            @endif
                        </td>
                        <td>
                            <a data-runner-details href="{{ route('admin.registrations.show', [$item, 'return_query' => http_build_query(request()->query())]) }}" class="stitch-code-badge">
                                {{ $item->registration_code }}
                            </a>
                        </td>
                        <td>
                            <div class="stitch-runner-cell">
                                <div class="stitch-runner-avatar">
                                    {{ strtoupper(substr($item->first_name, 0, 1) . substr($item->last_name, 0, 1)) }}
                                </div>
                                <div>
                                    <div class="stitch-runner-name">{{ $item->first_name }} {{ $item->last_name }}</div>
                                    <div class="stitch-runner-sub">{{ $item->email }}</div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <strong>{{ $item->race?->event?->translated('title') ?? '—' }}</strong>
                            @if ($item->race?->event?->starts_at)<small style="display:block;color:var(--st-text-muted);">{{ $item->race->event->starts_at->format('d M Y') }}</small>@endif
                        </td>
                        <td>
                            <div style="display: flex; flex-direction: column; gap: 3px;">
                                <span class="stitch-distance-chip" style="width: fit-content;">
                                    {{ $item->race?->distance_label ?? '—' }}
                                </span>
                                <small style="color: var(--st-text-muted); font-size: 11px;">{{ $item->race?->name }}</small>
                            </div>
                        </td>
                        <td>
                            <div style="font-weight: 700; font-size: 13px; color: var(--st-text-primary);">
                                {{ ucfirst($item->kit_type) }}
                                @if($item->shirt_size)
                                    <span style="display: inline-block; padding: 1px 6px; background: #f1f5f9; border-radius: 4px; font-size: 10px; color: #475569; margin-left: 4px;">{{ $item->shirt_size }}</span>
                                @endif
                            </div>
                        </td>
                        <td>
                            @if($item->team?->name || $item->team_name)
                                <span style="display: inline-flex; align-items: center; gap: 4px; font-weight: 600; font-size: 12px; color: #0284c7;">
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                                    <span>{{ $item->team?->name ?? $item->team_name }}</span>
                                </span>
                            @else
                                <span style="color: var(--st-text-muted);">—</span>
                            @endif
                        </td>
                        <td>
                            <div style="display: flex; flex-direction: column; gap: 4px;">
                                <div style="display: flex; align-items: center; gap: 6px;">
                                    <span class="stitch-badge status-{{ $item->payment_status }}">
                                        @if($item->payment_status === 'paid')
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                                            <span>{{ (float) $item->amount == 0 ? __('Free') : __('Paid') }}</span>
                                        @elseif($item->payment_status === 'pending')
                                            <span style="width: 6px; height: 6px; border-radius: 50%; background: #f59e0b;"></span>
                                            <span>Pending</span>
                                        @else
                                            <span>{{ ucfirst($item->payment_status) }}</span>
                                        @endif
                                    </span>
                                    <b style="font-size: 12px; color: var(--st-text-primary);">{{ $item->currency }} {{ number_format($item->amount, 2) }}</b>
                                </div>
                                @if($item->promo_code)
                                    <div style="font-size: 11px; color: #047857; display: flex; align-items: center; gap: 4px;">
                                        <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m20.59 13.41-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/></svg>
                                        <span><b>{{ $item->promo_code }}</b> (-{{ number_format($item->discount_amount, 2) }})</span>
                                    </div>
                                @endif
                            </div>
                        </td>
                        <td style="color: var(--st-text-muted); font-size: 12px; white-space: nowrap;">
                            {{ $item->created_at?->format('d M Y') }}
                        </td>
                        <td style="text-align: right;">
                            <a data-runner-details href="{{ route('admin.registrations.show', [$item, 'return_query' => http_build_query(request()->query())]) }}" class="stitch-btn stitch-btn-secondary" style="padding: 6px 14px; font-size: 11px;">
                                <span>Details</span>
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="12" style="text-align: center; padding: 48px 20px; color: var(--st-text-muted);">
                            <div style="display: flex; flex-direction: column; align-items: center; gap: 8px;">
                                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="1.5"><circle cx="11" cy="11" r="8"/><line x1="21" x2="16.65" y1="21" y2="16.65"/></svg>
                                <span style="font-size: 14px; font-weight: 700; color: #475569;">No registrations found</span>
                                <small>Try adjusting your search criteria or filters.</small>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div class="stitch-pagination-wrap">
        {{ $registrations->links() }}
    </div>
</div>
<dialog id="runner-details-dialog" aria-label="{{ __('Runner Profile') }}" style="position:fixed;inset:0 0 0 auto;margin:0;width:min(100%,1100px);max-width:100%;height:100%;max-height:100%;padding:0;border:0;box-shadow:0 0 30px #163b3140;">
    <div style="display:flex;justify-content:space-between;align-items:center;padding:12px 20px;background:#fff;border-bottom:1px solid #dce7e0"><strong>{{ __('Runner Profile') }}</strong><button type="button" id="close-runner-details" class="stitch-btn stitch-btn-secondary">{{ __('Close') }} ✕</button></div>
    <iframe title="{{ __('Runner Profile') }}" id="runner-details-frame" style="width:100%;height:calc(100% - 65px);border:0;background:#f7faf8"></iframe>
</dialog>
<script>
const runnerDialog = document.getElementById('runner-details-dialog');
document.querySelectorAll('[data-runner-details]').forEach(link => link.addEventListener('click', event => {
    if (event.ctrlKey || event.metaKey || event.shiftKey || event.button !== 0 || !runnerDialog.showModal) return;
    event.preventDefault();
    const url = new URL(link.href); url.searchParams.set('embedded', '1');
    document.getElementById('runner-details-frame').src = url;
    runnerDialog.showModal();
}));
document.getElementById('close-runner-details').addEventListener('click', () => runnerDialog.close());
runnerDialog.addEventListener('close', () => { document.getElementById('runner-details-frame').src = 'about:blank'; });
document.querySelectorAll('[form="qr-reminder-form"]').forEach(box => box.addEventListener('change', () => {
    const label = document.getElementById('reminder-label');
    const count = document.querySelectorAll('[form="qr-reminder-form"]:checked').length;
    label.textContent = count ? `${label.dataset.selected} (${count})` : label.dataset.all;
}));
</script>
@endsection
