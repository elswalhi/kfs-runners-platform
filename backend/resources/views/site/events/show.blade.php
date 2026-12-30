@extends('site.layout')

@section('title', $event->translated('title') . ' · KFS Runners')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/kfs-events.css') }}?v=20261103-events-retouch-3">
    <style>
        .kfs-detail-section-card { background: #fff; border: 1px solid #dce5e1; border-radius: 12px; padding: 20px 22px; margin-top: 20px; }
        html.dark .kfs-detail-section-card { background: #121e1a; border-color: #223830; color: #f1f6f3; }
        .kfs-detail-section-card h3 { margin: 0 0 12px; font-size: 18px; color: #064b3e; }
        html.dark .kfs-detail-section-card h3 { color: #10b981; }
        .kfs-phase-list { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 10px; }
        .kfs-phase-item { border: 1px solid #dce5e1; border-radius: 8px; padding: 12px; background: #f8faf9; }
        .kfs-phase-item.is-active { border-color: #064b3e; background: #edf7f1; }
        html.dark .kfs-phase-item { background: #16241f; border-color: #273f35; }
        html.dark .kfs-phase-item.is-active { border-color: #10b981; background: #19382b; }
        .kfs-race-cat-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 14px; margin-top: 12px; }
        .kfs-race-cat-card { border: 1px solid #dce5e1; border-radius: 10px; padding: 16px; background: #fff; display: flex; flex-direction: column; gap: 8px; }
        html.dark .kfs-race-cat-card { background: #14231e; border-color: #233930; }
        .kfs-faq-item { border-bottom: 1px solid #e5ece8; padding: 10px 0; }
        html.dark .kfs-faq-item { border-bottom-color: #223830; }
        .kfs-faq-item summary { cursor: pointer; font-weight: 700; font-size: 14px; }
        .kfs-faq-item p { margin: 8px 0 0; font-size: 13px; color: #526a62; line-height: 1.7; }
        html.dark .kfs-faq-item p { color: #94aba0; }
        .kfs-pre-line { white-space: pre-line; font-size: 14px; line-height: 1.8; }
        .kfs-event-status-pill { display: inline-flex; align-items: center; padding: 4px 10px; border-radius: 99px; font-size: 11px; font-weight: 800; background: #dcfce7; color: #166534; }
        .kfs-event-status-pill--coming_soon { background: #dbeafe; color: #1e40af; }
        .kfs-event-status-pill--sold_out { background: #fee2e2; color: #991b1b; }
        .kfs-event-status-pill--closed, .kfs-event-status-pill--previous { background: #e2e8f0; color: #334155; }
    </style>
@endpush

@section('content')
@php
    $cover = $event->coverPhoto;
    $galleryPhotos = $event->photos->reject(fn ($photo) => $photo->is_cover)->values();
    if ($galleryPhotos->isEmpty() && $cover) {
        $galleryPhotos = collect([$cover]);
    }
    $faqItems = $event->translatedFaq();
@endphp

<main class="kfs-events-page kfs-event-detail-page" data-event-detail>
    <div class="wrap kfs-event-breadcrumbs">
        <a class="kfs-event-back" href="{{ route('events.index') }}"><span aria-hidden="true">←</span>{{ __('All events') }}</a>
        <nav aria-label="{{ __('Breadcrumb') }}">
            <a href="{{ route('home') }}">{{ __('Home') }}</a><span aria-hidden="true">/</span>
            <a href="{{ route('events.index') }}">{{ __('Events') }}</a><span aria-hidden="true">/</span>
            <span aria-current="page">{{ $event->translated('title') }}</span>
        </nav>
    </div>

    <section class="kfs-event-detail-hero">
        <img class="kfs-event-cover" src="{{ $cover?->publicUrl() ?? asset('images/kfs-runners-hero.png') }}" alt="{{ $cover?->alt ?: $event->translated('title') }}" fetchpriority="high">
        <div class="kfs-event-detail-shade" aria-hidden="true"></div>
        <div class="wrap kfs-event-detail-hero-content">
            <div class="kfs-event-hero-meta">
                <span class="kfs-event-status-pill kfs-event-status-pill--{{ $eventStatus }}">{{ $eventStatusLabel }}</span>
                @if ($event->event_year)<span>{{ $event->event_year }}</span>@endif
                @if ($event->starts_at)<span>{{ $event->starts_at->translatedFormat('l, d F Y · H:i') }}</span>@endif
                @if ($event->translated('location'))<span><i aria-hidden="true">⌖</i>{{ $event->translated('location') }}</span>@endif
            </div>
            <h1>{{ $event->translated('title') }}</h1>
            @if ($event->translated('summary'))<p class="kfs-event-detail-summary">{{ $event->translated('summary') }}</p>@endif
        </div>
    </section>

    <section class="kfs-event-detail-content">
        <div class="wrap kfs-event-detail-layout">
            <article class="kfs-event-story">
                <p class="kfs-event-detail-kicker"><span></span>{{ __('EVENT STORY') }}</p>
                <h2>{{ $event->translated('title') }}</h2>
                @if ($event->translated('summary'))<p class="kfs-event-lead">{{ $event->translated('summary') }}</p>@endif
                @if ($event->translated('description'))
                    <div class="kfs-event-description">{{ $event->translated('description') }}</div>
                @elseif (! $event->translated('summary'))
                    <p class="kfs-event-story-empty">{{ __('Details for this event will be added soon.') }}</p>
                @endif

                @if ($event->registrationPhases->isNotEmpty())
                    <div class="kfs-detail-section-card">
                        <h3>{{ __('Registration phases') }}</h3>
                        <div class="kfs-phase-list">
                            @foreach ($event->registrationPhases as $phase)
                                @php $isActive = $activePhase && $activePhase->id === $phase->id; @endphp
                                <div class="kfs-phase-item {{ $isActive ? 'is-active' : '' }}">
                                    <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;">
                                        <strong>{{ $phase->translatedName() }}</strong>
                                        @if ($isActive)<span style="font-size:10px;font-weight:800;color:#064b3e;">{{ __('ACTIVE') }}</span>@endif
                                    </div>
                                    <small style="display:block;color:#617371;margin-top:4px;font-size:12px;">
                                        {{ $phase->starts_at->format('d M Y') }} – {{ $phase->ends_at->format('d M Y') }}
                                    </small>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if ($event->races->isNotEmpty())
                    <div class="kfs-detail-section-card">
                        <h3>{{ __('Distance categories & tickets') }}</h3>
                        <div class="kfs-race-cat-grid">
                            @foreach ($event->races as $race)
                                @foreach ($race->kitPrices as $kit)
                                    @php
                                        $info = $racePricing[$kit->id] ?? null;
                                        $res = $info['resident'] ?? null;
                                        $intl = $info['international'] ?? null;
                                        $rem = $info['remaining'] ?? null;
                                        $avail = $info['available'] ?? false;
                                    @endphp
                                    <div class="kfs-race-cat-card">
                                        <div style="display:flex;justify-content:space-between;align-items:center;">
                                            <strong style="font-size:18px;color:#064b3e;">{{ $race->distance_label }}</strong>
                                            <span style="font-size:11px;font-weight:800;color:{{ $avail ? '#166534' : '#991b1b' }};">
                                                {{ $avail ? ($rem !== null ? __(':count left', ['count' => $rem]) : __('Available')) : __('Unavailable') }}
                                            </span>
                                        </div>
                                        <div><strong>{{ $race->name }}</strong> · {{ $kit->label ?: ucfirst($kit->kit_type) . ' Kit' }}</div>
                                        @if ($race->min_age || $race->max_age || $kit->min_age)
                                            <small style="color:#617371;">
                                                {{ __('Age limit') }}:
                                                {{ $kit->min_age ?? $race->min_age ?? 0 }}+
                                                @if ($race->max_age) – {{ $race->max_age }} @endif
                                            </small>
                                        @endif
                                        @if ($res)
                                            <div style="font-size:16px;font-weight:900;color:#b81420;">
                                                @if ($res['amount'] <= 0)
                                                    {{ __('Free') }}
                                                @else
                                                    {{ $res['currency'] }} {{ number_format($res['amount'], 0) }}
                                                @endif
                                            </div>
                                            @if ($intl)
                                                <small style="color:#617371;">{{ __('International') }}: {{ $intl['currency'] }} {{ number_format($intl['amount'], 0) }}</small>
                                            @endif
                                            @if ($res['deadline'])
                                                <small style="color:#617371;">{{ __('Deadline') }}: {{ $res['deadline']->format('d M Y H:i') }}</small>
                                            @endif
                                        @endif
                                        @if ($avail && $eventStatus === 'open')
                                            <a class="kfs-events-button primary" style="margin-top:auto;padding:8px 14px;font-size:12px;" href="{{ route('events.register', ['event' => $event->slug, 'race' => $race->slug, 'kit' => $kit->kit_type]) }}">
                                                {{ __('Register now') }} →
                                            </a>
                                        @endif
                                    </div>
                                @endforeach
                            @endforeach
                        </div>
                    </div>
                @endif

                @if ($event->translated('schedule'))
                    <div class="kfs-detail-section-card"><h3>{{ __('Race schedule') }}</h3><div class="kfs-pre-line">{{ $event->translated('schedule') }}</div></div>
                @endif
                @if ($event->translated('kit_pickup'))
                    <div class="kfs-detail-section-card"><h3>{{ __('Kit collection') }}</h3><div class="kfs-pre-line">{{ $event->translated('kit_pickup') }}</div></div>
                @endif
                @if ($event->translated('included_items'))
                    <div class="kfs-detail-section-card"><h3>{{ __('What is included') }}</h3><div class="kfs-pre-line">{{ $event->translated('included_items') }}</div></div>
                @endif
                @if ($event->translated('rules'))
                    <div class="kfs-detail-section-card"><h3>{{ __('Race rules') }}</h3><div class="kfs-pre-line">{{ $event->translated('rules') }}</div></div>
                @endif
                @if ($event->translated('age_restrictions'))
                    <div class="kfs-detail-section-card"><h3>{{ __('Age restrictions') }}</h3><div class="kfs-pre-line">{{ $event->translated('age_restrictions') }}</div></div>
                @endif
                @if ($event->addons->isNotEmpty())
                    <div class="kfs-detail-section-card">
                        <h3>{{ __('Optional add-ons') }}</h3>
                        <ul style="list-style:none;padding:0;margin:0;display:grid;gap:8px;">
                            @foreach ($event->addons as $addon)
                                <li style="display:flex;justify-content:space-between;gap:12px;font-size:14px;">
                                    <span><strong>{{ $addon->translated('name') }}</strong>@if ($addon->translated('description')) — <small style="color:#617371;">{{ $addon->translated('description') }}</small>@endif</span>
                                    <strong>{{ $addon->currency }} {{ number_format($addon->price, 0) }}</strong>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                @if (! empty($faqItems))
                    <div class="kfs-detail-section-card">
                        <h3>{{ __('FAQ') }}</h3>
                        @foreach ($faqItems as $item)
                            <details class="kfs-faq-item">
                                <summary>{{ $item['question'] }}</summary>
                                <p>{{ $item['answer'] }}</p>
                            </details>
                        @endforeach
                    </div>
                @endif

                <a class="kfs-event-return-link" href="{{ route('events.index') }}"><span aria-hidden="true">←</span>{{ __('Back to all events') }}</a>
            </article>

            <aside class="kfs-event-detail-aside" aria-labelledby="kfs-event-information-title">
                <div class="kfs-event-aside-heading">
                    <span class="kfs-event-aside-icon" aria-hidden="true">i</span>
                    <h2 id="kfs-event-information-title">{{ __('Event information') }}</h2>
                </div>
                <div class="kfs-event-info-row"><span>{{ __('Status') }}</span><strong>{{ $eventStatusLabel }}</strong></div>
                @if ($event->event_year)
                    <div class="kfs-event-info-row"><span>{{ __('Year') }}</span><strong>{{ $event->event_year }}</strong></div>
                @endif
                @if ($event->translated('location'))
                    <div class="kfs-event-info-row"><span>{{ __('Location') }}</span><strong>{{ $event->translated('location') }}</strong></div>
                @endif
                @if ($event->map_url)
                    <div class="kfs-event-info-row"><span>{{ __('Map') }}</span><strong><a href="{{ $event->map_url }}" target="_blank" rel="noopener noreferrer">{{ __('Open map') }} ↗</a></strong></div>
                @endif
                @if ($event->starts_at)
                    <div class="kfs-event-info-row"><span>{{ __('Race day') }}</span><strong>{{ $event->starts_at->translatedFormat('l, d F Y') }}</strong></div>
                    <div class="kfs-event-info-row"><span>{{ __('Start time') }}</span><strong>{{ $event->starts_at->format('H:i') }}</strong></div>
                @endif
                @if ($activePhase)
                    <div class="kfs-event-info-row"><span>{{ __('Active phase') }}</span><strong>{{ $activePhase->translatedName() }}</strong></div>
                    <div class="kfs-event-info-row"><span>{{ __('Phase ends') }}</span><strong>{{ $activePhase->ends_at->format('d M Y H:i') }}</strong></div>
                @endif
                @if ($event->countdown_enabled && $raceDateTime && $event->starts_at->isFuture())
                    <div class="kfs-countdown-card kfs-event-countdown" id="kfs-race-countdown" data-target="{{ $raceDateTime }}" aria-label="{{ __('Countdown to race day') }}">
                        <div class="kfs-countdown-header"><span aria-hidden="true">●</span>{{ __('RACE DAY COUNTDOWN') }}</div>
                        <div class="kfs-countdown-grid">
                            <div class="kfs-countdown-unit"><span class="kfs-countdown-number" id="countdown-days">--</span><span class="kfs-countdown-label">{{ __('DAYS') }}</span></div>
                            <span class="kfs-countdown-sep">:</span>
                            <div class="kfs-countdown-unit"><span class="kfs-countdown-number" id="countdown-hours">--</span><span class="kfs-countdown-label">{{ __('HOURS') }}</span></div>
                            <span class="kfs-countdown-sep">:</span>
                            <div class="kfs-countdown-unit"><span class="kfs-countdown-number" id="countdown-mins">--</span><span class="kfs-countdown-label">{{ __('MINS') }}</span></div>
                            <span class="kfs-countdown-sep">:</span>
                            <div class="kfs-countdown-unit"><span class="kfs-countdown-number" id="countdown-secs">--</span><span class="kfs-countdown-label">{{ __('SECS') }}</span></div>
                        </div>
                    </div>
                @endif
                @if ($event->races->isNotEmpty())
                    <div class="kfs-event-info-row"><span>{{ __('Race distances') }}</span><strong>{{ $event->races->pluck('distance_label')->unique()->join(' · ') }}</strong></div>
                @endif
                @if ($startingPrice !== null && $eventStatus === 'open')
                    <div class="kfs-event-info-row"><span>{{ __('Starting from') }}</span><strong>{{ $startingPrice['amount'] <= 0 ? __('Free') : $startingPrice['currency'] . ' ' . number_format($startingPrice['amount'], 0) }}</strong></div>
                @endif
                @if ($eventStatus === 'open')
                    <a class="kfs-events-button primary" href="{{ route('events.register', $event->slug) }}">{{ __('Register for this event') }} <span aria-hidden="true">→</span></a>
                @endif
            </aside>
        </div>
    </section>

    <section class="kfs-event-gallery" aria-labelledby="kfs-event-gallery-title">
        <div class="wrap">
            <div class="kfs-event-gallery-heading">
                <div>
                    <p class="kfs-event-detail-kicker"><span></span>{{ __('MEMORIES IN MOTION') }}</p>
                    <h2 id="kfs-event-gallery-title">{{ __('Photo gallery') }}</h2>
                    <p>{{ __('Moments from this KFS Runners event.') }}</p>
                </div>
                @if ($galleryPhotos->isNotEmpty())
                    <span class="kfs-event-gallery-count"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h3l2-2h6l2 2h3v12H4z"/><circle cx="12" cy="13" r="3"/></svg>{{ $galleryPhotos->count() }} {{ __('photos') }}</span>
                @endif
            </div>

            @if ($galleryPhotos->isNotEmpty())
                <div class="kfs-event-gallery-grid">
                    @foreach ($galleryPhotos as $photo)
                        <a class="kfs-event-gallery-item" href="{{ $photo->publicUrl() }}" data-event-photo data-photo-src="{{ $photo->publicUrl() }}" data-photo-alt="{{ $photo->alt ?: $event->translated('title') }}" aria-label="{{ __('Open event photo') }}: {{ $photo->alt ?: $event->translated('title') }}" @if ($loop->first) data-gallery-first @endif>
                            <img src="{{ $photo->publicUrl() }}" alt="{{ $photo->alt ?: $event->translated('title') }}" loading="lazy">
                            <span aria-hidden="true">↗</span>
                        </a>
                    @endforeach
                </div>
            @else
                <div class="kfs-event-gallery-empty">
                    <span class="kfs-event-gallery-empty-icon" aria-hidden="true">▧</span>
                    <div><h3>{{ __('Photos are not available yet.') }}</h3><p>{{ __('Please check back later for this event gallery.') }}</p></div>
                    @if ($event->drive_url)<a class="kfs-events-button primary" href="{{ $event->drive_url }}" target="_blank" rel="noopener noreferrer">{{ __('Open photo album') }} <span aria-hidden="true">↗</span></a>@endif
                </div>
            @endif

            @if ($galleryPhotos->isNotEmpty() && $event->drive_url)
                <div class="kfs-event-drive-callout">
                    <p>{{ __('Want to view the full album?') }}</p>
                    <a href="{{ $event->drive_url }}" target="_blank" rel="noopener noreferrer">{{ __('Open Google Drive album') }} <span aria-hidden="true">↗</span></a>
                </div>
            @endif
        </div>
    </section>

    @if ($galleryPhotos->isNotEmpty())
        <dialog class="kfs-event-lightbox" aria-label="{{ __('Photo viewer') }}" data-event-lightbox>
            <button class="kfs-lightbox-close" type="button" data-lightbox-close aria-label="{{ __('Close photo viewer') }}">×</button>
            <button class="kfs-lightbox-nav previous" type="button" data-lightbox-previous aria-label="{{ __('Previous photo') }}">←</button>
            <figure><img data-lightbox-image src="" alt=""><figcaption data-lightbox-caption></figcaption></figure>
            <button class="kfs-lightbox-nav next" type="button" data-lightbox-next aria-label="{{ __('Next photo') }}">→</button>
            <p class="kfs-lightbox-count" data-lightbox-count aria-live="polite"></p>
        </dialog>
    @endif
</main>
@endsection

@push('scripts')
@if ($galleryPhotos->isNotEmpty())
<script>
    (() => {
        const page = document.querySelector('[data-event-detail]');
        const dialog = page?.querySelector('[data-event-lightbox]');
        if (!page || !dialog || typeof dialog.showModal !== 'function') return;

        const photos = [...page.querySelectorAll('[data-event-photo]')];
        const image = dialog.querySelector('[data-lightbox-image]');
        const caption = dialog.querySelector('[data-lightbox-caption]');
        const counter = dialog.querySelector('[data-lightbox-count]');
        let activeIndex = 0;

        const showPhoto = (index) => {
            activeIndex = (index + photos.length) % photos.length;
            const photo = photos[activeIndex];
            image.src = photo.dataset.photoSrc;
            image.alt = photo.dataset.photoAlt || '';
            caption.textContent = photo.dataset.photoAlt || '';
            counter.textContent = `${activeIndex + 1} / ${photos.length}`;
        };

        photos.forEach((photo, index) => photo.addEventListener('click', (event) => {
            event.preventDefault();
            showPhoto(index);
            dialog.showModal();
        }));

        dialog.querySelector('[data-lightbox-close]')?.addEventListener('click', () => dialog.close());
        dialog.querySelector('[data-lightbox-previous]')?.addEventListener('click', () => showPhoto(activeIndex - 1));
        dialog.querySelector('[data-lightbox-next]')?.addEventListener('click', () => showPhoto(activeIndex + 1));
        dialog.addEventListener('click', (event) => { if (event.target === dialog) dialog.close(); });
        dialog.addEventListener('keydown', (event) => {
            if (event.key === 'ArrowLeft') showPhoto(activeIndex - 1);
            if (event.key === 'ArrowRight') showPhoto(activeIndex + 1);
        });
    })();
</script>
@endif
@endpush
