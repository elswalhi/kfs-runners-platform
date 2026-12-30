@extends('admin.layout')

@section('title', __('Identity corrections') . ' · KFS Runners')

@section('content')
<div class="stitch-page-header" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:20px;">
    <div>
        <h1 style="margin:0;">{{ __('Identity correction requests') }}</h1>
        <p style="margin:6px 0 0;color:#64748b;font-size:13px;">
            {{ __('Review and approve or reject runner identity change requests. All actions are recorded in the audit log.') }}
        </p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a href="{{ route('admin.identity-corrections.index', ['status' => 'pending']) }}" class="stitch-btn {{ $status === 'pending' ? 'stitch-btn-primary' : 'stitch-btn-secondary' }}">{{ __('Pending') }} ({{ $pendingCount }})</a>
        <a href="{{ route('admin.identity-corrections.index', ['status' => 'approved']) }}" class="stitch-btn {{ $status === 'approved' ? 'stitch-btn-primary' : 'stitch-btn-secondary' }}">{{ __('Approved') }}</a>
        <a href="{{ route('admin.identity-corrections.index', ['status' => 'rejected']) }}" class="stitch-btn {{ $status === 'rejected' ? 'stitch-btn-primary' : 'stitch-btn-secondary' }}">{{ __('Rejected') }}</a>
    </div>
</div>

@if (session('success'))
    <div class="admin-inline-success">{{ session('success') }}</div>
@endif
@if ($errors->any())
    <div class="admin-inline-error">
        @foreach ($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif

<div class="stitch-table-panel">
    <div style="overflow-x:auto;">
        <table class="stitch-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>{{ __('Runner') }}</th>
                    <th>{{ __('Field') }}</th>
                    <th>{{ __('Current') }}</th>
                    <th>{{ __('Requested') }}</th>
                    <th>{{ __('Reason') }}</th>
                    <th>{{ __('Status') }}</th>
                    <th>{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($requests as $item)
                    <tr>
                        <td>#{{ $item->id }}</td>
                        <td>
                            <strong>{{ $item->runnerAccount?->first_name }} {{ $item->runnerAccount?->last_name }}</strong>
                            <div style="font-size:11px;color:#64748b;">{{ $item->runnerAccount?->email }}</div>
                        </td>
                        <td><code>{{ $item->field_name }}</code></td>
                        <td>{{ $item->maskedValue($item->current_value) ?: '—' }}</td>
                        <td><strong>{{ $item->maskedValue($item->requested_value) }}</strong></td>
                        <td style="max-width:220px;font-size:12px;">{{ $item->reason }}</td>
                        <td>
                            <span class="admin-status">{{ __(ucfirst($item->status)) }}</span>
                            @if ($item->reviewed_at)
                                <div style="font-size:11px;color:#64748b;">{{ $item->reviewer?->name }} · {{ $item->reviewed_at->format('Y-m-d H:i') }}</div>
                            @endif
                        </td>
                        <td>
                            @if ($item->status === 'pending')
                                <form method="POST" action="{{ route('admin.identity-corrections.review', $item) }}" style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
                                    @csrf
                                    <input type="text" name="review_notes" placeholder="{{ __('Notes (optional)') }}" style="height:32px;padding:0 8px;border:1px solid #cbd5e1;border-radius:6px;font-size:12px;width:140px;">
                                    <button type="submit" name="decision" value="approved" class="stitch-btn stitch-btn-primary" style="padding:6px 10px;font-size:11px;">{{ __('Approve') }}</button>
                                    <button type="submit" name="decision" value="rejected" class="stitch-btn stitch-btn-secondary" style="padding:6px 10px;font-size:11px;">{{ __('Reject') }}</button>
                                </form>
                            @else
                                <span style="font-size:12px;color:#64748b;">{{ $item->review_notes ?: '—' }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="admin-empty-state">{{ __('No identity correction requests found.') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($requests->hasPages())
        <div class="admin-table-footer">{{ $requests->links() }}</div>
    @endif
</div>
@endsection
