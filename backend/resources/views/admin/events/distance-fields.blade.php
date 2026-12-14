@php
    $section = $distance ? 'race-'.$distance->id : 'new';
    $retry = old('pricing_section') === $section && old('distance_form') === '1';
    $value = fn ($field, $fallback = null) => $retry ? old($field) : ($distance?->{$field} ?? $fallback);
@endphp
<input type="hidden" name="pricing_section" value="{{ $section }}">
<input type="hidden" name="distance_form" value="1">
<div class="distance-fields">
    <label>{{ __('Race name') }}<input name="name" value="{{ $value('name') }}" placeholder="Half Marathon" maxlength="120" required></label>
    <label>{{ __('Distance label') }}<input name="distance_label" value="{{ $value('distance_label') }}" placeholder="21 KM" maxlength="40" required></label>
    <label>{{ __('Category') }}
        <select name="category_type">
            @foreach(['individual' => __('Individual'), 'family' => __('Family'), 'para' => __('Para race')] as $key => $label)
                <option value="{{ $key }}" @selected($value('category_type') === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </label>
    <label>{{ __('Race slug') }}<input name="slug" value="{{ $value('slug') }}" dir="ltr" placeholder="half-marathon" maxlength="120" required></label>
    <label>{{ __('Bib number start') }}<input type="number" name="bib_number_start" value="{{ $value('bib_number_start') }}" min="1" max="999999999" placeholder="2121" required></label>
    <label>{{ __('Sort order') }}<input type="number" name="sort_order" min="0" max="10000" value="{{ $value('sort_order', $event->races->max('sort_order') + 1) }}" required></label>
</div>
@if(!$distance)
    @if($event->kitTemplates->isNotEmpty())
        <fieldset class="kit-choices">
            <legend>{{ __('Kits for this distance') }} <span class="kit-total"><span data-selected-count></span> / {{ $event->kitTemplates->count() }}</span></legend>
            <p>{{ $free ? __('Registration is free. Runners pay EGP 0 regardless of the listed price.') : __('Choose kits and set prices for this distance only.') }}</p>
            @foreach($event->kitTemplates as $template)
                @php($checked = !$retry || in_array($template->id, (array) old('kit_ids', [])))
                <div class="kit-choice">
                    <label class="pricing-check">
                        <input type="checkbox" name="kit_ids[]" value="{{ $template->id }}" @checked($checked)>
                        <span>{{ $template->label }}
                            @if($template->requires_shirt)<small>{{ __('T-shirt size required') }}</small>@endif
                        </span>
                    </label>
                    <label>{{ __('Price (EGP)') }}
                        <input type="number" name="kit_prices[{{ $template->id }}]" aria-label="{{ __('Price for :kit', ['kit' => $template->label]) }}"
                            value="{{ old('kit_prices.'.$template->id, $template->price) }}" min="{{ $minimum }}" max="1000000" step="0.01" @disabled(!$checked) @required($checked)>
                    </label>
                </div>
            @endforeach
        </fieldset>
    @else
        <p>{{ __('Add default kits to this event or enter a price below.') }}</p>
        <div class="distance-fields">
            <label>{{ __('Full kit price (optional)') }}<input type="number" name="full_price" value="{{ old('full_price') }}" min="{{ $minimum }}" step="0.01" placeholder="650"></label>
            <label>{{ __('Basic kit price (optional)') }}<input type="number" name="basic_price" value="{{ old('basic_price') }}" min="{{ $minimum }}" step="0.01" placeholder="450"></label>
        </div>
    @endif
@endif
<div class="distance-actions">
    <input type="hidden" name="is_active" value="0">
    <label class="pricing-check"><input type="checkbox" name="is_active" value="1" @checked($value('is_active', true))> {{ __('Available for registration') }}</label>
    <button class="stitch-btn stitch-btn-primary">{{ $distance ? __('Save distance') : __('Add distance') }}</button>
</div>
