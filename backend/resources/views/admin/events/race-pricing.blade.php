@php
    $free = $event->invitation_required || $event->free_registration;
    $minimum = $free ? 0 : 1.01;
    $resume = old('pricing_section', session('pricing_section'));
@endphp
<section class="event-config-panel" data-event-panel="race-pricing" role="tabpanel" hidden id="race-pricing" data-resume="{{ $resume }}">
    <header>
        <div>
            <h2>{{ __('Race distances & pricing') }}</h2>
            <p>{{ $event->translated('title') }} · {{ $event->races->count() }} {{ $event->races->count() === 1 ? __('distance') : __('distances') }}</p>
        </div>
        <button type="button" class="stitch-btn stitch-btn-primary" aria-controls="new-distance" id="add-distance-button">＋ {{ __('Add distance') }}</button>
    </header>
    @if($resume && $errors->any())
        <div class="event-admin-flash error" role="alert">@foreach($errors->all() as $message)<div>{{ $message }}</div>@endforeach</div>
    @endif
    <details class="pricing-box" id="new-distance" @if($resume === 'new' || (!$resume && $event->races->isEmpty())) open @endif>
        <summary>{{ __('Add a distance to this event') }}</summary>
        <form method="POST" action="{{ route('admin.events.races.store', $event) }}" class="pricing-body">
            @csrf
            @include('admin.events.distance-fields', ['distance' => null])
        </form>
    </details>
    <details class="pricing-box pricing-defaults" @if($resume === 'templates') open @endif>
        <summary>{{ __('Default kits for new distances') }} <span class="kit-total">{{ $event->kitTemplates->count() }}</span></summary>
        <div class="pricing-body">
            <p>{{ __('Changes to these kits apply only to new distances.') }}</p>
            @foreach($event->kitTemplates as $template)
                <form method="POST" action="{{ route('admin.events.kit-templates.destroy', [$event, $template]) }}" id="remove-template-{{ $template->id }}" onsubmit="return confirm(@js(__('Remove this default from future distances?')))" hidden>@csrf @method('DELETE')</form>
                <form method="POST" action="{{ route('admin.events.kit-templates.update', [$event, $template]) }}" class="kit-editor">
                    @csrf @method('PUT')
                    @include('admin.events.kit-fields', ['section' => 'templates', 'kit' => $template, 'defaultKit' => true])
                </form>
            @endforeach
            <form method="POST" action="{{ route('admin.events.kit-templates.store', $event) }}" class="kit-editor">
                @csrf
                @include('admin.events.kit-fields', ['section' => 'templates', 'kit' => null, 'defaultKit' => true])
            </form>
        </div>
    </details>
    @foreach ($event->races as $race)
        @php($section = 'race-'.$race->id)
        <details class="pricing-box" @if($resume === $section) open @endif>
            <summary>
                <span class="distance-badge">{{ $race->distance_label }}</span>
                <span class="distance-info">{{ $race->name }}
                    <small>{{ $race->registrations_count }} {{ __('registrations') }} · {{ __('Bib numbers start at') }} {{ $race->bib_number_start }}</small>
                </span>
                <span class="kit-overview">
                    @foreach($race->kitPrices->where('is_active', true) as $kit)
                        <span>{{ $kit->label ?: ucfirst($kit->kit_type).' Kit' }} <bdi>{{ $free ? __('Free') : 'EGP '.number_format($kit->price, 2) }}</bdi></span>
                    @endforeach
                </span>
                <span class="event-admin-race-state {{ $race->is_active ? 'on' : 'off' }}">{{ $race->is_active ? __('Active') : __('Paused') }}</span>
            </summary>
            <div class="pricing-body">
                <form method="POST" action="{{ route('admin.events.races.update', [$event, $race]) }}">
                    @csrf @method('PUT')
                    @include('admin.events.distance-fields', ['distance' => $race])
                </form>
                <h3>{{ __('Kits for this distance') }}</h3>
                @foreach($race->kitPrices as $kit)
                    <form method="POST" action="{{ route('admin.events.races.kits.update', [$event, $race, $kit]) }}" class="kit-editor">
                        @csrf @method('PUT')
                        @include('admin.events.kit-fields', ['defaultKit' => false])
                    </form>
                @endforeach
                <details class="extra-kit" @if($resume === $section && old('kit_form') === 'kit-new') open @endif>
                    <summary>＋ {{ __('Add kit') }}</summary>
                    <form method="POST" action="{{ route('admin.events.races.kits.store', [$event, $race]) }}" class="kit-editor">
                        @csrf
                        @include('admin.events.kit-fields', ['kit' => null, 'defaultKit' => false])
                    </form>
                </details>
                @if ($race->registrations_count === 0)
                    <form method="POST" action="{{ route('admin.events.races.destroy', [$event, $race]) }}" onsubmit="return confirm(@js(__('Remove this distance from the event?')))">
                        @csrf @method('DELETE')
                        <button class="event-admin-delete">{{ __('Remove distance') }}</button>
                    </form>
                @endif
            </div>
        </details>
    @endforeach
</section>
