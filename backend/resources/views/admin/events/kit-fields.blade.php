@php
    $formKey = ($defaultKit ? 'default-' : 'kit-').($kit?->id ?? 'new');
    $retry = old('pricing_section') === $section && old('kit_form') === $formKey;
    $label = $kit?->label ?? ($kit ? ucfirst($kit->kit_type).' Kit' : '');
@endphp
<input type="hidden" name="pricing_section" value="{{ $section }}">
<input type="hidden" name="kit_form" value="{{ $formKey }}">
@if(!$kit && !$defaultKit)
    <label>{{ __('Kit code') }}<input name="kit_type" value="{{ $retry ? old('kit_type') : '' }}" required maxlength="20" pattern="[A-Za-z0-9_\-]+"></label>
@endif
<label>{{ __('Kit name') }}<input name="label" value="{{ $retry ? old('label') : $label }}" required maxlength="100"></label>
<label>{{ $defaultKit ? __('Default price (EGP)') : __('Price (EGP)') }}
    <input name="price" type="number" min="{{ $minimum }}" max="1000000" step="0.01" value="{{ $retry ? old('price') : $kit?->price }}" required>
</label>
<label class="pricing-check">
    <input type="checkbox" name="requires_shirt" value="1" @checked($retry ? old('requires_shirt') : ($defaultKit ? $kit?->requires_shirt : $kit?->needsShirt()))>
    {{ __('T-shirt size required') }}
</label>
@if($kit && !$defaultKit)
    <label class="pricing-check"><input type="checkbox" name="is_active" value="1" @checked($retry ? old('is_active') : $kit->is_active)> {{ __('Active') }}</label>
@endif
<div class="kit-actions">
    <button class="stitch-btn {{ $kit ? 'stitch-btn-secondary' : 'stitch-btn-primary' }}">
        {{ $defaultKit ? ($kit ? __('Save default') : __('Add default kit')) : ($kit ? __('Save kit') : __('Add kit')) }}
    </button>
    @if($kit && $defaultKit)
        <button class="event-admin-delete" form="remove-template-{{ $kit->id }}" aria-label="{{ __('Remove default') }} · {{ $label }}">{{ __('Remove default') }}</button>
    @endif
</div>
