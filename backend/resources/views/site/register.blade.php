@extends('site.layout')

@section('title', __('Register for KFS Runners'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/kfs-runner-registration.css') }}">
@endpush

@section('content')
@php
    $registerHeroImage = \App\Support\SiteMedia::url('register', 'hero', asset('images/kfs-runners-hero.png'));
    $registerHeroVideo = \App\Support\SiteMedia::videoUrl('register');
    $requiredRunnerFields = $event?->requiredRegistrationFields() ?? ['birthDate', 'gender', 'idNumber'];
@endphp
<main class="register-page">
    <section class="register-hero" data-hero-section><div class="register-hero-bg" style="background-image: linear-gradient(90deg,rgba(3,35,30,.94) 0%,rgba(3,35,30,.75) 55%,rgba(3,35,30,.45) 100%), url('{{ $registerHeroImage }}')" aria-hidden="true"></div>
        @if ($registerHeroVideo)
            <video class="kfs-hero-video" data-hero-video autoplay muted loop playsinline preload="metadata" poster="{{ $registerHeroImage }}" aria-hidden="true" tabindex="-1">
                <source src="{{ $registerHeroVideo }}" type="{{ \App\Support\SiteMedia::videoMimeType(\App\Support\SiteMedia::videoPath('register')) }}">
            </video>
            <div class="kfs-hero-video-shade" aria-hidden="true"></div>
            @include('site.partials.hero-video-controls')
        @endif
        <div class="wrap register-hero-inner">
        <div class="register-intro"><a href="{{ route('home') }}" class="back-link">← {{ __('Back to home') }}</a><span class="eyebrow-pill"><span class="pulse-dot"></span> {{ __('KFS RUNNERS · KAFR EL-SHEIKH') }}</span><h1>{{ __('YOUR RACE.') }}<br><span>{{ __('YOUR STORY.') }}</span></h1><p>{{ __('Choose your distance, pick your kit, and take the first step toward your next finish line.') }}</p><div class="register-points"><span>♢ {{ __('Secure registration') }}</span><span>♙ {{ __('Solo or team entry') }}</span></div></div>
        <div class="register-summary-top"><span>{{ __('YOUR SELECTED RACE') }}</span><b id="summary-distance">{{ $races->firstWhere('slug', old('race', request('race'))) ? $races->firstWhere('slug', old('race', request('race')))->distance_label : ($races->first()?->distance_label ?? '—') }}</b><small id="summary-race">{{ $races->firstWhere('slug', old('race', request('race'))) ? $races->firstWhere('slug', old('race', request('race')))->name : ($races->first()?->name ?? __('Race category')) }}</small><div class="summary-rule"></div><span>{{ __('PACKAGE') }}</span><b id="summary-kit">{{ __('Full Kit') }}</b><small id="summary-kit-subtitle">{{ __('The complete race-day experience') }}</small><div class="summary-price"><small>{{ __('Ticket price preview') }}</small><strong id="summary-price">—</strong></div></div>
    </div></section>

    <section class="registration-workspace"><div class="wrap registration-layout">
        <div class="registration-form-col">
            <!-- Modern Stepper Progress Bar (ui-skills baseline) -->
            <div class="kfs-stepper-container" id="kfs-stepper">
                <div class="kfs-stepper-progress-track">
                    <div class="kfs-stepper-progress-bar" id="stepper-progress-bar" style="width: 33.33%;"></div>
                </div>
                <div class="kfs-stepper-list" role="tablist">
                    <button type="button" class="kfs-step-item active" data-step-target="1" id="step-btn-1">
                        <span class="kfs-step-badge">1</span>
                        <span class="kfs-step-title">
                            <small>{{ __('STEP 01') }}</small>
                            <strong>{{ __('Step 1: Distance & Kit') }}</strong>
                        </span>
                    </button>
                    <button type="button" class="kfs-step-item" data-step-target="2" id="step-btn-2">
                        <span class="kfs-step-badge">2</span>
                        <span class="kfs-step-title">
                            <small>{{ __('STEP 02') }}</small>
                            <strong>{{ __('Step 2: Runner Details') }}</strong>
                        </span>
                    </button>
                    <button type="button" class="kfs-step-item" data-step-target="3" id="step-btn-3">
                        <span class="kfs-step-badge">3</span>
                        <span class="kfs-step-title">
                            <small>{{ __('STEP 03') }}</small>
                            <strong>{{ $event?->invitation_required ? __('Step 3: Review') : __('Step 3: Review & Pay') }}</strong>
                        </span>
                    </button>
                </div>
            </div>

            @if ($errors->any()) <div class="form-alert alert-error" role="alert">{{ $errors->first() }}</div> @endif
            @if (session('payment_error')) <div class="form-alert alert-error" role="alert">{{ session('payment_error') }}@if(session('payment_reference')) Registration reference: <strong>{{ session('payment_reference') }}</strong>.@endif</div> @endif
            <div id="payment-return-message" class="form-alert alert-info" role="status" hidden></div>
            <div id="cash-voucher-panel" class="cash-voucher cash-voucher-pending" aria-live="polite" hidden>
                <span class="cash-voucher-kicker">{{ $event?->invitation_required ? __('Free registration') : __('EasyKash payment') }}</span><h3 id="payment-title">{{ __('Checking payment status') }}</h3><p id="payment-description">{{ $event?->invitation_required ? __('Checking your registration.') : __('We are checking the signed EasyKash confirmation. Keep your registration reference.') }}</p>
                <div id="voucher-box" class="cash-voucher-code" hidden>
                    <div class="cash-voucher-code-details">
                        <span id="voucher-label" class="cash-voucher-code-label"></span>
                        <strong id="voucher-value" dir="ltr"></strong>
                        <small id="voucher-instructions"></small>
                        <small id="voucher-expiry" hidden></small>
                    </div>
                    <button type="button" id="copy-voucher" class="kfs-copy-btn">{{ __('Copy') }}</button>
                </div>
                <div class="cash-voucher-meta"><span>Registration reference</span><b id="payment-reference"></b><span>Payment status</span><b id="payment-status">Confirming</b></div>
                <small class="cash-voucher-note">{{ $event?->invitation_required ? __('Keep your registration reference; do not submit another registration.') : __('Your payment status will update automatically after EasyKash confirms it. Keep your registration reference; do not submit another registration.') }}</small>
            </div>

            <form class="runner-form" method="POST" action="{{ route('register.store') }}" enctype="multipart/form-data" id="runner-form">
                @csrf
                @if ($event)<input type="hidden" name="event" value="{{ $event->slug }}">@endif
                @unless ($registrationOpen)
                    <div class="register-payment-alert" role="status">{{ __('Registration for this event is currently closed.') }}</div>
                @endunless

                <!-- ================= STEP 1: DISTANCE & KIT (MULTI-TICKET CART) ================= -->
                <div class="kfs-step-view active" data-step-view="1">
                    <div class="form-title-row">
                        <div>
                            <span class="form-step">{{ __('STEP 01 / 03') }}</span>
                            <h2>{{ __('CHOOSE YOUR') }} <span>{{ __('CHALLENGE') }}</span></h2>
                            <p>{{ __('Pick distance and package for yourself, or register a group of runners together.') }}</p>
                        </div>
                        <div class="secure-label">♙ {{ __('Select distance & kit') }}</div>
                    </div>

                    <!-- Dynamic Tickets Container -->
                    <div id="tickets-container">
                        <!-- Primary Ticket (Ticket #1) -->
                        <div class="kfs-ticket-card" id="ticket-card-1">
                            <div class="kfs-ticket-header">
                                <span class="kfs-ticket-badge">🎟 {{ __('Runner') }} #1 ({{ __('Main contact & buyer') }})</span>
                                <span class="kfs-ticket-price" id="ticket-price-1" style="font-weight:900;">—</span>
                            </div>

                            <div class="form-section-heading" style="margin-top:0;"><span>◇</span><span>{{ __('Choose your race') }}</span></div>
                            <input type="hidden" name="race" id="race-value" value="{{ old('race', request('race', $races->first()?->slug)) }}">
                            <div class="race-select-grid" id="race-options">
                                @foreach ($races as $race)
                                    @php
                                        $full = $race->kitPrices->firstWhere('kit_type', 'full');
                                        $basic = $race->kitPrices->firstWhere('kit_type', 'basic');
                                    @endphp
                                    <button type="button" class="race-select-card" data-race="{{ $race->slug }}" data-name="{{ $race->name }}" data-distance="{{ $race->distance_label }}" data-full="{{ ($event?->invitation_required || $event?->free_registration) ? 0 : ($full?->price ?? '') }}" data-basic="{{ ($event?->invitation_required || $event?->free_registration) ? 0 : ($basic?->price ?? '') }}">
                                        <span class="race-select-check"><span class="radio-empty"></span></span><span class="select-distance">{{ $race->distance_label }}</span><strong>{{ $race->name }}</strong><small>{{ $race->category_type === 'family' ? __('Bring your family and enjoy the race together.') : ($race->category_type === 'para' ? __('An inclusive race experience made for every runner.') : __('A challenge for every pace and every goal.')) }}</small>
                                    </button>
                                @endforeach
                            </div>

                            <div class="form-section-heading section-heading-spaced"><span>♧</span><span>{{ __('Select your kit') }}</span></div>
                            <input type="hidden" name="kit" id="kit-value" value="{{ old('kit', request('kit', 'full')) }}">
                            <div class="kit-select-grid" id="kit-options">
                            </div>

                            <div class="shirt-size-panel" id="shirt-size-panel"><div class="shirt-size-copy"><span>♧</span><div><b>{{ __('T-shirt size') }} <span>*</span></b><small>{{ __('This kit includes a T-shirt. Select your size.') }}</small></div></div><div class="shirt-size-options">
                                @foreach (['S','M','L','XL','XXL'] as $size)<button type="button" data-size="{{ $size }}" class="shirt-size-choice">{{ $size }}</button>@endforeach
                            </div><input type="hidden" name="shirtSize" id="shirt-size" value="{{ old('shirtSize') }}"><small class="field-hint" id="shirt-size-hint">{{ __('Please select a size to continue.') }}</small></div>
                        </div>

                        <!-- Extra Tickets Inserted Here Dynamically -->
                        <div id="extra-tickets-list"></div>
                    </div>

                    <!-- Add Another Runner Button (EasyKash Multi-ticket feature) -->
                    @unless($event?->invitation_required)<button type="button" class="kfs-add-ticket-btn" id="add-runner-ticket-btn">
                        <span>＋</span> <span>{{ __('Add another runner') }}</span>
                    </button>@endunless

                    <div class="kfs-step-nav-bar" style="justify-content: flex-end;">
                        <button type="button" class="kfs-btn-next" id="step-1-next-btn">
                            <span>{{ __('Next: Runner details') }}</span> <span>→</span>
                        </button>
                    </div>
                </div>

                <!-- ================= STEP 2: RUNNER DETAILS ================= -->
                <div class="kfs-step-view" data-step-view="2">
                    <div class="form-title-row">
                        <div>
                            <span class="form-step">{{ __('STEP 02 / 03') }}</span>
                            <h2>{{ __('RUNNER') }} <span>{{ __('DETAILS') }}</span></h2>
                            <p>{{ $event?->invitation_required ? __('Enter your details to complete your free registration.') : __('Enter runner details. Runner #1 is the primary contact who receives tickets and completes payment.') }}</p>
                        </div>
                        <div class="secure-label">♙ {{ __('Your information stays protected') }}</div>
                    </div>

                    @if ($canUseSavedRunnerDetails)
                        <div class="runner-profile-fill">
                            <p>{{ __('Fill empty fields for Runner 1 from your account. You can edit them before checkout.') }}</p>
                            <button class="btn btn-dark" type="button" id="use-saved-runner-details">{{ __('Use my saved details') }}</button>
                            <span id="saved-runner-details-result" role="status"></span>
                        </div>
                    @endif

                    <!-- Attendees / Runners Details Container -->
                    <div id="attendees-container">
                        <!-- Runner 1 Attendee Card (Main Contact & Buyer) -->
                        <div class="kfs-attendee-section" id="attendee-card-1">
                            <div class="kfs-attendee-header">
                                <b class="kfs-attendee-title" style="font-size:12px;">{{ __('Runner') }} #1 ({{ __('Main contact & buyer') }} · <span id="attendee-race-label-1">—</span>)</b>
                                <small class="kfs-attendee-badge" style="font-weight:700; padding:3px 8px; border-radius:4px;">{{ $event?->invitation_required ? __('Receives registration confirmation') : __('Receives payment confirmation & e-tickets') }}</small>
                            </div>
                            <div class="form-grid two-col">
                                <label>{{ __('First name') }} <b>*</b>
                                    <div class="kfs-field-wrap">
                                        <input required name="firstName" id="input-firstName" autocomplete="given-name" value="{{ old('firstName', old('buyerFirstName')) }}" placeholder="{{ __('First name') }}">
                                        <span class="kfs-validation-badge">✓</span>
                                    </div>
                                </label>
                                <label>{{ __('Last name') }} <b>*</b>
                                    <div class="kfs-field-wrap">
                                        <input required name="lastName" id="input-lastName" autocomplete="family-name" value="{{ old('lastName', old('buyerLastName')) }}" placeholder="{{ __('Last name') }}">
                                        <span class="kfs-validation-badge">✓</span>
                                    </div>
                                </label>
                                <label>{{ __('Email address') }} <b>*</b>
                                    <div class="kfs-field-wrap">
                                        <input required type="email" name="email" id="input-email" autocomplete="email" value="{{ old('email', old('buyerEmail')) }}" placeholder="you@example.com">
                                        <span class="kfs-validation-badge">✓</span>
                                    </div>
                                </label>
                                <label>{{ __('Phone number') }} <b>*</b>
                                    <div class="kfs-field-wrap">
                                        <input required type="tel" name="phone" id="input-phone" autocomplete="tel" value="{{ old('phone', old('buyerPhone')) }}" placeholder="010 1234 5678">
                                        <span class="kfs-validation-badge">✓</span>
                                    </div>
                                    <small class="kfs-field-hint" id="phone-validation-hint" data-default="{{ __('Use an Egyptian mobile number. Local and +20 formats are accepted.') }}">{{ __('Use an Egyptian mobile number. Local and +20 formats are accepted.') }}</small>
                                </label>
                                <label>{{ __('Date of birth') }} @if(in_array('birthDate', $requiredRunnerFields))<b>*</b>@endif
                                    <div class="kfs-field-wrap">
                                        <input @required(in_array('birthDate', $requiredRunnerFields)) type="date" name="birthDate" id="input-birthDate" max="{{ now()->subDay()->toDateString() }}" value="{{ old('birthDate') }}">
                                        <span class="kfs-validation-badge">✓</span>
                                    </div>
                                </label>
                                <label>{{ __('Gender') }} @if(in_array('gender', $requiredRunnerFields))<b>*</b>@endif
                                    <div class="kfs-field-wrap">
                                        <span class="select-wrap">
                                            <select @required(in_array('gender', $requiredRunnerFields)) name="gender" id="input-gender">
                                                <option value="">{{ __('Choose gender') }}</option>
                                                <option value="male" @selected(old('gender') === 'male')>{{ __('Male') }}</option>
                                                <option value="female" @selected(old('gender') === 'female')>{{ __('Female') }}</option>
                                            </select>
                                            <span>⌄</span>
                                        </span>
                                        <span class="kfs-validation-badge">✓</span>
                                    </div>
                                </label>
                                <label class="full-span">{{ __('ID / Passport number') }} @if(in_array('idNumber', $requiredRunnerFields))<b>*</b>@endif
                                    <div class="kfs-field-wrap">
                                        <input @required(in_array('idNumber', $requiredRunnerFields)) name="idNumber" id="input-idNumber" value="{{ old('idNumber') }}" placeholder="{{ __('ID / Passport number') }}">
                                        <span class="kfs-validation-badge">✓</span>
                                    </div>
                                </label>
                            </div>

                            <!-- Runner #1 Document Upload -->
                            <div class="kfs-runner-doc-wrap" style="margin-top:16px; padding-top:14px; border-top:1px dashed #dce8e1;">
                                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                                    <span style="font-size:11px; font-weight:800; color:#064b3e; display:flex; align-items:center; gap:6px;">
                                        <span>⇧</span> {{ __('Runner document') }}
                                    </span>
                                    <small style="color:#778b82; font-size:10px;">{{ __('Optional') }}</small>
                                </div>
                                <label class="upload-drop" id="upload-drop-1">
                                    <input type="file" name="idFile" id="runner-1-doc-file" class="kfs-runner-doc-file" data-runner-target="file-name-1" accept="image/jpeg,image/png,application/pdf">
                                    <span class="upload-icon">⇧</span>
                                    <span>
                                        <b id="file-name-1">{{ __('Upload ID / passport (optional)') }}</b>
                                        <small>{{ __('JPG, PNG or PDF · Max 2 MB') }}</small>
                                    </span>
                                </label>
                            </div>
                        </div>

                        <!-- Extra Attendees Injected Dynamically for Runners #2+ -->
                        <div id="extra-attendees-list"></div>
                    </div>

                    <div class="team-select-group" style="margin-top:20px;">
                        <label class="team-name-label" style="display:block; font-weight:700; font-size:12px; color:#064b3e; margin-bottom:8px;">
                            <span>🏃 {{ __('Your Team - الفريق') }}</span>
                            <small style="color:#778b82; font-weight:normal;">({{ __('Optional') }})</small>
                            <div class="kfs-field-wrap" style="margin-top:6px;">
                                <span class="select-wrap" style="width:100%;">
                                    <select name="teamName" id="team-name-select" style="width:100%; height:46px; border:1px solid #c9d8d0; border-radius:8px; padding:0 14px; font-size:13px; color:#113a30; background:#ffffff;">
                                        <option value="">{{ __('Individual / No team') }} ({{ __('Optional') }})</option>
                                        @foreach (config('teams.list') as $teamOption)
                                            <option value="{{ $teamOption }}" @selected(old('teamName') === $teamOption)>{{ $teamOption }}</option>
                                        @endforeach
                                    </select>
                                    <span>⌄</span>
                                </span>
                            </div>
                        </label>
                        <div id="other-team-wrap" style="margin-top:8px; display:none;">
                            <input type="text" id="other-team-input" placeholder="{{ __('Type your team / running club name') }}" style="width:100%; height:44px; border:1px solid #c9d8d0; border-radius:8px; padding:0 14px; font-size:13px; color:#113a30; background:#ffffff;">
                        </div>
                    </div>

                    <div class="kfs-step-nav-bar">
                        <button type="button" class="kfs-btn-back" id="step-2-back-btn">
                            <span>←</span> <span>{{ __('Back') }}</span>
                        </button>
                        <button type="button" class="kfs-btn-next" id="step-2-next-btn">
                            <span>{{ __('Next: Review & pay') }}</span> <span>→</span>
                        </button>
                    </div>
                </div>

                <!-- ================= STEP 3: REVIEW & PAYMENT (SINGLE CHECKOUT) ================= -->
                <div class="kfs-step-view" data-step-view="3">
                    <div class="form-title-row">
                        <div>
                            <span class="form-step">{{ __('STEP 03 / 03') }}</span>
                            @if($event?->invitation_required)
                                <h2>{{ __('Review registration') }}</h2><p>{{ __('This invitation provides free registration for one runner.') }}</p>
                            @else
                                <h2>{{ __('REVIEW &') }} <span>{{ __('PAYMENT') }}</span></h2><p>{{ __('Verify all runners in this order, apply discounts, and complete single checkout via EasyKash.') }}</p>
                            @endif
                        </div>
                        <div class="secure-label">♙ {{ $event?->invitation_required ? __('Free registration') : __('Secure checkout with EasyKash') }}</div>
                    </div>

                    <!-- Primary Contact Preview -->
                    <div class="kfs-buyer-preview-box" style="border:1px solid #dce8e1; border-radius:10px; padding:16px 20px; margin-top:16px;">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                            <span class="kfs-buyer-badge" style="font-size:10px; font-weight:800; letter-spacing:1px; text-transform:uppercase;">{{ __('Main contact & buyer') }}</span>
                            <button type="button" id="edit-buyer-btn" style="background:none; border:none; color:#ed1b2f; font-size:11px; font-weight:800; cursor:pointer;">✎ {{ __('Edit') }}</button>
                        </div>
                        <div style="display:flex; gap:20px; flex-wrap:wrap; font-size:11px;" class="kfs-buyer-details">
                            <div><span style="color:#778b82;">{{ __('Name') }}:</span> <b id="review-buyer-name">—</b></div>
                            <div><span style="color:#778b82;">{{ __('Email address') }}:</span> <b id="review-buyer-email">—</b></div>
                            <div><span style="color:#778b82;">{{ __('Phone number') }}:</span> <b id="review-buyer-phone">—</b></div>
                        </div>
                    </div>

                    <!-- Itemized Runners Order List -->
                    <div class="form-section-heading section-heading-spaced"><span>🎟</span><span>{{ __('Order summary') }}</span></div>
                    <div class="kfs-order-items-list" id="review-runners-list"></div>

                    <!-- Promo Code Box -->
                    @unless($event?->invitation_required)
                    <div class="form-section-heading section-heading-spaced"><span>%</span><span>{{ __('Promo code or voucher') }}</span><small>{{ __('Optional') }}</small></div>
                    <div class="promo-code-box" style="background:#f8faf9; border:1px solid #dce5df; border-radius:8px; padding:16px; margin-top:10px;">
                        <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
                            <input type="text" id="promo-code-input" placeholder="e.g. KFS50" maxlength="64" value="{{ old('promoCode') }}" style="flex:1; min-width:160px; height:42px; border:1px solid #c9d8d0; border-radius:6px; padding:0 12px; font-family:monospace; font-weight:700; text-transform:uppercase; font-size:13px; color:#064b3e; background:#fff;">
                            <button type="button" id="apply-promo-btn" style="height:42px; padding:0 18px; background:#064b3e; color:#ffffff; border:none; border-radius:6px; font-size:11px; font-weight:800; text-transform:uppercase; letter-spacing:0.5px; cursor:pointer; transition:all 0.2s;">
                                {{ __('Apply') }}
                            </button>
                            <button type="button" id="remove-promo-btn" style="height:42px; padding:0 14px; background:#fff1f2; color:#be123c; border:1px solid #fecdd3; border-radius:6px; font-size:11px; font-weight:800; cursor:pointer;" hidden>
                                {{ __('Remove') }}
                            </button>
                        </div>
                        <div id="promo-feedback" style="margin-top:10px; font-size:11px; font-weight:600; line-height:1.4;" hidden></div>
                        <input type="hidden" name="promoCode" id="applied-promo-code" value="{{ old('promoCode') }}">
                    </div>
                    @endunless

                    <label class="terms-check"><input type="checkbox" name="terms" id="input-terms" value="1" required><span>{{ __('I confirm that the details provided are correct and agree to the race terms and conditions.') }} <b>*</b></span></label>
                    <button class="btn btn-red form-submit" type="submit" id="submit-registration" @disabled($races->isEmpty() || ! $registrationOpen)>
                        <span id="submit-btn-text">{{ $event?->invitation_required ? __('Complete free registration') : __('Proceed to pay for all runners') }}</span> <span>→</span>
                    </button>
                    @unless($event?->invitation_required)<p class="form-fineprint">♙ Payment is confirmed by EasyKash’s signed server callback.</p>@endunless

                    <div class="kfs-step-nav-bar">
                        <button type="button" class="kfs-btn-back" id="step-3-back-btn">
                            <span>←</span> <span>{{ __('Back to details') }}</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <aside class="registration-order-col">
            <div class="order-card">
                <div class="order-card-heading">
                    <div>
                        <span class="form-step">{{ __('YOUR ENTRY') }}</span>
                        <h3>{{ __('Registration') }} <span>{{ __('summary') }}</span></h3>
                    </div>
                    <span class="order-lock">♙</span>
                </div>
                <div class="order-race-image">
                    <div class="order-race-photo" style="background-image: linear-gradient(90deg,rgba(2,36,29,.8),rgba(2,36,29,.2)), url('{{ \App\Support\SiteMedia::url('register', 'order-card', asset('images/kfs-runners-hero.png')) }}')"></div>
                    <div class="order-race-overlay">
                        <span>KFS RUNNERS</span>
                        <b id="order-distance">{{ $races->first()?->distance_label ?? '—' }}</b>
                        <small id="order-race">{{ $races->first()?->name ?? __('Race category') }}</small>
                    </div>
                </div>
                <div class="order-detail-row"><span>{{ __('Total tickets') }}</span><b id="order-tickets-count">1 Ticket</b></div>
                <div class="order-detail-row"><span>{{ __('Race distance') }}</span><b id="order-distance-row">{{ $races->first()?->distance_label ?? '—' }}</b></div>
                <div class="order-detail-row"><span>{{ __('Race kit') }}</span><b id="order-kit-row">{{ __('Full Kit') }}</b></div>
                <div class="order-detail-row" id="order-shirt-row"><span>{{ __('T-shirt size') }}</span><b id="order-shirt">Not selected</b></div>
                <div class="order-divider"></div>
                <div class="order-price-line"><span>{{ __('Entry fee') }}</span><strong id="order-price">—</strong></div>
                <div class="order-price-line" id="order-discount-row" style="color:#047857;" hidden>
                    <span>{{ __('Promo discount') }} (<b id="order-promo-label"></b>)</span>
                    <strong id="order-discount" style="color:#047857;">—</strong>
                </div>
                <div class="order-price-total"><span>{{ __('Total preview') }}</span><strong id="order-total">—</strong></div>
                <p class="order-tax-note">{{ $event?->invitation_required ? __('This invitation provides free registration for one runner.') : __('Final price, availability, and payment status are confirmed by Laravel.') }}</p>
                <div class="order-benefits"><span>♢ {{ __('Secure registration') }}</span><span>{{ $event?->invitation_required ? __('Free registration') : '▭ EasyKash checkout' }}</span></div>
            </div>
            <div class="need-help-card">
                <h4>Need help choosing?</h4>
                <p>Choose the distance that feels right for you. The best race is the one you show up for.</p>
                <a href="{{ route('home') }}#race-categories" class="text-link">Explore the event <span>→</span></a>
            </div>
        </aside>
    </div></section>

    <!-- Mobile Floating Sticky Checkout Dock -->
    <div class="kfs-mobile-checkout-dock" id="mobile-checkout-dock">
        <div class="kfs-dock-meta">
            <span class="kfs-dock-label" id="dock-race-label">1 Ticket · 10K Full Kit</span>
            <b class="kfs-dock-price" id="dock-price-value">—</b>
        </div>
        <button type="button" class="kfs-dock-btn" id="dock-action-btn">
            <span id="dock-action-text">{{ __('Next: Runner details') }}</span> <span>→</span>
        </button>
    </div>
</main>
@endsection

@push('scripts')
@php
    $racesPayload = $races->map(function ($r) use ($event) {
        return [
            'id' => $r->id,
            'slug' => $r->slug,
            'name' => $r->name,
            'distance' => $r->distance_label,
            'category_type' => $r->category_type,
            'kits' => $r->kitPrices->map(fn ($kit) => ['code' => $kit->kit_type, 'label' => $kit->label ?: (ucfirst($kit->kit_type) . ' Kit'), 'requires_shirt' => $kit->needsShirt(), 'price' => ($event?->invitation_required || $event?->free_registration) ? 0 : (float) $kit->price])->values(),
            'full_available' => $r->kitPrices->contains('kit_type', 'full'),
            'basic_available' => $r->kitPrices->contains('kit_type', 'basic'),
            'full_price' => ($event?->invitation_required || $event?->free_registration) ? 0 : (float) ($r->kitPrices->firstWhere('kit_type', 'full')?->price ?? 0),
            'basic_price' => ($event?->invitation_required || $event?->free_registration) ? 0 : (float) ($r->kitPrices->firstWhere('kit_type', 'basic')?->price ?? 0),
        ];
    })->values();
@endphp
<script>
(() => {
    const allRaces = @json($racesPayload);
    const invitationRequired = @json((bool) $event?->invitation_required);
    const requiredRunnerFields = @json($requiredRunnerFields);

    // Multi-ticket Cart State (EasyKash model)
    let tickets = [
        {
            id: 1,
            race: '{{ old('race', request('race', $races->first()?->slug)) }}',
            kit: '{{ old('kit', request('kit', 'full')) }}',
            shirtSize: '{{ old('shirtSize') }}'
        }
    ];

    const raceInput = document.getElementById('race-value');
    const kitInput = document.getElementById('kit-value');
    const shirtInput = document.getElementById('shirt-size');
    const promoInput = document.getElementById('promo-code-input');
    const appliedPromoHidden = document.getElementById('applied-promo-code');
    const applyPromoBtn = document.getElementById('apply-promo-btn');
    const removePromoBtn = document.getElementById('remove-promo-btn');
    const promoFeedback = document.getElementById('promo-feedback');
    const orderDiscountRow = document.getElementById('order-discount-row');
    const orderPromoLabel = document.getElementById('order-promo-label');
    const orderDiscount = document.getElementById('order-discount');

    let appliedPromo = null;
    let currentStep = {{ $errors->any() ? 2 : 1 }};

    const priceFormat = new Intl.NumberFormat('en-EG', { style: 'currency', currency: 'EGP', minimumFractionDigits: 0, maximumFractionDigits: 2 });
    const price = value => priceFormat.format(Number(value || 0));
    const setText = (id, value) => { const node = document.getElementById(id); if (node) node.textContent = value; };
    const escapeHtml = str => String(str ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/'/g, '&#39;').replace(/</g, '&lt;').replace(/>/g, '&gt;');

    function getTicketPrice(t) {
        const race = allRaces.find(r => r.slug === t.race) || allRaces[0];
        if (!race) return 0;
        return race.kits.find(k => k.code === t.kit)?.price ?? 0;
    }
    const selectedKit = t => (allRaces.find(r => r.slug === t.race)?.kits || []).find(k => k.code === t.kit);
    const kitLabel = t => selectedKit(t)?.label || t.kit;

    function renderTickets() {
        const extraTicketsContainer = document.getElementById('extra-tickets-list');
        const extraAttendeesContainer = document.getElementById('extra-attendees-list');

        // Capture existing inputs keyed by ticket ID so user data is never lost when removing an extra ticket
        const savedAttendeeValues = {};
        if (extraAttendeesContainer) {
            extraAttendeesContainer.querySelectorAll('.kfs-attendee-section').forEach(sec => {
                const tid = Number(sec.dataset.ticketId);
                if (tid) {
                    savedAttendeeValues[tid] = {
                        firstName: sec.querySelector('input[name$="[firstName]"]')?.value || '',
                        lastName: sec.querySelector('input[name$="[lastName]"]')?.value || '',
                        birthDate: sec.querySelector('input[name$="[birthDate]"]')?.value || '',
                        gender: sec.querySelector('select[name$="[gender]"]')?.value || '',
                        idNumber: sec.querySelector('input[name$="[idNumber]"]')?.value || '',
                        linkedToken: sec.querySelector('.kfs-linked-token')?.value || '',
                        linkedEmail: sec.querySelector('.kfs-lookup-email')?.value || '',
                        maskedId: sec.querySelector('.kfs-linked-token')?.dataset.maskedId || '',
                    };
                }
            });
        }

        if (extraTicketsContainer) {
            extraTicketsContainer.innerHTML = '';
            tickets.slice(1).forEach((t, idx) => {
                const tNum = idx + 2;
                const race = allRaces.find(r => r.slug === t.race) || allRaces[0];
                const card = document.createElement('div');
                card.className = 'kfs-ticket-card';
                card.id = `ticket-card-${tNum}`;
                card.dataset.ticketId = t.id;

                card.innerHTML = `
                    <div class="kfs-ticket-header">
                        <span class="kfs-ticket-badge">🎟 {{ __('Runner') }} #${tNum}</span>
                        <div style="display:flex; align-items:center; gap:12px;">
                            <b class="kfs-ticket-price" style="font-weight:900;">${price(getTicketPrice(t))}</b>
                            <button type="button" class="kfs-ticket-remove-btn" data-remove-ticket="${t.id}">✕ {{ __('Remove ticket') }}</button>
                        </div>
                    </div>
                    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:12px; margin-bottom:12px;">
                        <label style="font-size:10px; font-weight:800; color:#294b43; display:flex; flex-direction:column; gap:5px;">
                            {{ __('Choose your race') }} *
                            <select class="kfs-ticket-race-select" data-ticket-id="${t.id}" style="height:38px; border:1px solid #dce6e0; border-radius:6px; padding:0 8px; font-size:11px; background:#fff;">
                                ${allRaces.map(r => `<option value="${r.slug}" ${r.slug === t.race ? 'selected' : ''}>${r.distance} - ${r.name}</option>`).join('')}
                            </select>
                        </label>
                        <label style="font-size:10px; font-weight:800; color:#294b43; display:flex; flex-direction:column; gap:5px;">
                            {{ __('Select your kit') }} *
                            <select class="kfs-ticket-kit-select" data-ticket-id="${t.id}" style="height:38px; border:1px solid #dce6e0; border-radius:6px; padding:0 8px; font-size:11px; background:#fff;">
                                ${(race?.kits || []).map(k => `<option value="${escapeHtml(k.code)}" ${t.kit === k.code ? 'selected' : ''}>${escapeHtml(k.label)} (${price(k.price)})</option>`).join('')}
                            </select>
                        </label>
                        ${selectedKit(t)?.requires_shirt ? `
                            <label style="font-size:10px; font-weight:800; color:#294b43; display:flex; flex-direction:column; gap:5px;">
                                {{ __('T-shirt size') }} *
                                <select class="kfs-ticket-size-select" data-ticket-id="${t.id}" style="height:38px; border:1px solid #dce6e0; border-radius:6px; padding:0 8px; font-size:11px; background:#fff;">
                                    <option value="">{{ __('Select size') }}</option>
                                    ${['S','M','L','XL','XXL'].map(s => `<option value="${s}" ${s === t.shirtSize ? 'selected' : ''}>${s}</option>`).join('')}
                                </select>
                            </label>
                        ` : ''}
                    </div>
                `;
                extraTicketsContainer.appendChild(card);
            });
        }

        // Render attendee cards for extra runners (#2+) in Step 2 with remove button
        if (extraAttendeesContainer) {
            extraAttendeesContainer.innerHTML = '';
            tickets.slice(1).forEach((t, idx) => {
                const tNum = idx + 2;
                const race = allRaces.find(r => r.slug === t.race) || allRaces[0];
                const section = document.createElement('div');
                section.className = 'kfs-attendee-section';
                section.id = `attendee-card-${tNum}`;
                section.dataset.ticketId = t.id;

                const saved = savedAttendeeValues[t.id] || {};
                const valFn = saved.firstName || '';
                const valLn = saved.lastName || '';
                const valDob = saved.birthDate || '';
                const valGender = saved.gender || '';
                const valId = saved.idNumber || '';
                const valLinkedToken = saved.linkedToken || '';
                const valLinkedEmail = saved.linkedEmail || '';
                const valMaskedId = saved.maskedId || '';

                section.innerHTML = `
                    <div class="kfs-attendee-header">
                        <b class="kfs-attendee-title" style="font-size:12px;">{{ __('Runner') }} #${tNum} (${escapeHtml(race.distance)} · ${escapeHtml(kitLabel(t))})</b>
                        <div style="display:flex; align-items:center; gap:10px;">
                            <small style="color:#6b8278;">{{ __('Ticket') }} #${tNum}</small>
                            <button type="button" class="kfs-ticket-remove-btn" data-remove-ticket="${t.id}" title="{{ __('Remove ticket') }}">✕ {{ __('Remove ticket') }}</button>
                        </div>
                    </div>
                    <div class="kfs-lookup-box" data-lookup-box="${tNum}">
                        <div class="kfs-lookup-head">
                            <span>✉ {{ __('Load from another registered runner email') }}</span>
                            <small>{{ __('Enter their email to link their saved account in one click (no code needed).') }}</small>
                        </div>
                        <div class="kfs-lookup-row">
                            <input type="email" class="kfs-lookup-email" dir="ltr" placeholder="{{ __('Runner registered email') }}" autocomplete="off" value="${escapeHtml(valLinkedEmail)}">
                            <button type="button" class="kfs-lookup-send-btn">{{ __('Load runner') }}</button>
                            <button type="button" class="kfs-lookup-unlink-btn kfs-ticket-remove-btn" hidden>{{ __('Unlink') }}</button>
                        </div>
                        <div class="kfs-lookup-msg" hidden></div>
                    </div>
                    <input type="hidden" name="runners[${idx + 1}][linkedRunnerToken]" class="kfs-linked-token" id="input-linkedToken-${tNum}" value="${escapeHtml(valLinkedToken)}" data-masked-id="${escapeHtml(valMaskedId)}">
                    <div class="form-grid two-col">
                        <label>{{ __('First name') }} <b>*</b>
                            <div class="kfs-field-wrap">
                                <input required name="runners[${idx + 1}][firstName]" id="input-firstName-${tNum}" autocomplete="given-name" placeholder="{{ __('First name') }}" value="${escapeHtml(valFn)}">
                                <span class="kfs-validation-badge">✓</span>
                            </div>
                        </label>
                        <label>{{ __('Last name') }} <b>*</b>
                            <div class="kfs-field-wrap">
                                <input required name="runners[${idx + 1}][lastName]" id="input-lastName-${tNum}" autocomplete="family-name" placeholder="{{ __('Last name') }}" value="${escapeHtml(valLn)}">
                                <span class="kfs-validation-badge">✓</span>
                            </div>
                        </label>
                        <label data-sensitive-field="1">{{ __('Date of birth') }} ${requiredRunnerFields.includes('birthDate') ? '<b>*</b>' : ''}
                            <div class="kfs-field-wrap">
                                <input ${requiredRunnerFields.includes('birthDate') ? 'required' : ''} type="date" name="runners[${idx + 1}][birthDate]" id="input-birthDate-${tNum}" max="{{ now()->subDay()->toDateString() }}" value="${escapeHtml(valDob)}">
                                <span class="kfs-validation-badge">✓</span>
                            </div>
                        </label>
                        <label data-sensitive-field="1">{{ __('Gender') }} ${requiredRunnerFields.includes('gender') ? '<b>*</b>' : ''}
                            <div class="kfs-field-wrap">
                                <span class="select-wrap">
                                    <select ${requiredRunnerFields.includes('gender') ? 'required' : ''} name="runners[${idx + 1}][gender]" id="input-gender-${tNum}">
                                        <option value="">{{ __('Choose gender') }}</option>
                                        <option value="male" ${valGender === 'male' ? 'selected' : ''}>{{ __('Male') }}</option>
                                        <option value="female" ${valGender === 'female' ? 'selected' : ''}>{{ __('Female') }}</option>
                                    </select>
                                    <span>⌄</span>
                                </span>
                                <span class="kfs-validation-badge">✓</span>
                            </div>
                        </label>
                        <label class="full-span" data-sensitive-field="1">{{ __('ID / Passport number') }} ${requiredRunnerFields.includes('idNumber') ? '<b>*</b>' : ''}
                            <div class="kfs-field-wrap">
                                <input ${requiredRunnerFields.includes('idNumber') ? 'required' : ''} name="runners[${idx + 1}][idNumber]" id="input-idNumber-${tNum}" placeholder="{{ __('ID / Passport number') }}" value="${escapeHtml(valId)}">
                                <span class="kfs-validation-badge">✓</span>
                            </div>
                        </label>
                    </div>
                    <div class="kfs-runner-doc-wrap" style="margin-top:16px; padding-top:14px; border-top:1px dashed #dce8e1;">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                            <span style="font-size:11px; font-weight:800; color:#064b3e; display:flex; align-items:center; gap:6px;">
                                <span>⇧</span> {{ __('Runner document') }}
                            </span>
                            <small style="color:#778b82; font-size:10px;">{{ __('Optional') }}</small>
                        </div>
                        <label class="upload-drop" id="upload-drop-${tNum}">
                            <input type="file" name="runners[${idx + 1}][idFile]" id="runner-${tNum}-doc-file" class="kfs-runner-doc-file" data-runner-target="file-name-${tNum}" accept="image/jpeg,image/png,application/pdf">
                            <span class="upload-icon">⇧</span>
                            <span>
                                <b id="file-name-${tNum}">{{ __('Upload ID / passport (optional)') }}</b>
                                <small>{{ __('JPG, PNG or PDF · Max 2 MB') }}</small>
                            </span>
                        </label>
                    </div>
                    <input type="hidden" name="runners[${idx + 1}][race]" value="${t.race}">
                    <input type="hidden" name="runners[${idx + 1}][kit]" value="${t.kit}">
                    <input type="hidden" name="runners[${idx + 1}][shirtSize]" value="${t.shirtSize || ''}">
                `;
                extraAttendeesContainer.appendChild(section);

                // Attach live field validation listeners to dynamic fields
                const fn = section.querySelector(`#input-firstName-${tNum}`);
                const ln = section.querySelector(`#input-lastName-${tNum}`);
                const dob = section.querySelector(`#input-birthDate-${tNum}`);
                const gen = section.querySelector(`#input-gender-${tNum}`);
                const idn = section.querySelector(`#input-idNumber-${tNum}`);

                const checkField = (el, valid) => window.kfsSetFieldState?.(el, valid, (el?.value?.length || 0) > 0);
                if (fn) { fn.addEventListener('input', () => checkField(fn, fn.value.trim().length >= 2)); fn.addEventListener('blur', () => checkField(fn, fn.value.trim().length >= 2)); }
                if (ln) { ln.addEventListener('input', () => checkField(ln, ln.value.trim().length >= 2)); ln.addEventListener('blur', () => checkField(ln, ln.value.trim().length >= 2)); }
                if (dob) { dob.addEventListener('change', () => checkField(dob, !!dob.value && new Date(dob.value) < new Date())); }
                if (gen) { gen.addEventListener('change', () => checkField(gen, !!gen.value)); }
                if (idn) { idn.addEventListener('input', () => checkField(idn, idn.value.trim().length >= 4)); idn.addEventListener('blur', () => checkField(idn, idn.value.trim().length >= 4)); }

                // Bind instant 1-click lookup for registered runner email (no verification code)
                const lookupBox = section.querySelector('.kfs-lookup-box');
                if (lookupBox) {
                    const emailInput = lookupBox.querySelector('.kfs-lookup-email');
                    const loadBtn = lookupBox.querySelector('.kfs-lookup-send-btn');
                    const unlinkBtn = lookupBox.querySelector('.kfs-lookup-unlink-btn');
                    const tokenInput = section.querySelector('.kfs-linked-token');
                    const msgBox = lookupBox.querySelector('.kfs-lookup-msg');
                    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

                    const setMsg = (text, ok = true) => {
                        msgBox.hidden = false;
                        msgBox.textContent = text;
                        msgBox.className = 'kfs-lookup-msg ' + (ok ? 'is-ok' : 'is-err');
                    };

                    const setLinkedState = (linked, maskedId = '') => {
                        if (unlinkBtn) unlinkBtn.hidden = !linked;
                        if (tokenInput) tokenInput.dataset.maskedId = linked ? maskedId : '';
                        section.querySelectorAll('[data-sensitive-field="1"]').forEach(lbl => {
                            lbl.hidden = linked;
                        });
                        [dob, gen, idn].forEach(el => {
                            if (!el) return;
                            // Clear any prior red/green validation error classes immediately
                            el.classList.remove('is-valid', 'is-invalid');
                            el.closest('.kfs-field-wrap')?.classList.remove('is-valid', 'is-invalid');
                            if (linked) {
                                el.dataset.wasRequired = el.required ? '1' : '0';
                                el.required = false;
                                el.disabled = true;
                                el.value = '';
                                if (el === idn && maskedId) el.placeholder = maskedId;
                            } else {
                                el.disabled = false;
                                if (el.dataset.wasRequired === '1') el.required = true;
                                if (el === idn) el.placeholder = @json(__('ID / Passport number'));
                            }
                        });
                        if (fn) { fn.readOnly = linked; if (linked && fn.value.trim()) checkField(fn, true); }
                        if (ln) { ln.readOnly = linked; if (linked && ln.value.trim()) checkField(ln, true); }
                    };

                    if (valLinkedToken) {
                        setLinkedState(true, valMaskedId);
                        setMsg(@json(__('Runner account linked! Private ID & date of birth will be applied securely on submit.')) + (valMaskedId ? ` (${valMaskedId})` : ''), true);
                    }

                    unlinkBtn?.addEventListener('click', () => {
                        if (tokenInput) tokenInput.value = '';
                        setLinkedState(false);
                        msgBox.hidden = true;
                    });

                    loadBtn?.addEventListener('click', async () => {
                        const email = (emailInput?.value || '').trim();
                        if (!email || !email.includes('@')) {
                            setMsg(@json(__('Enter a valid email address.')), false);
                            return;
                        }
                        loadBtn.disabled = true;
                        try {
                            const res = await fetch(@json(route('runner.lookup.direct')), {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': csrf,
                                },
                                body: JSON.stringify({ email }),
                            });
                            const data = await res.json();
                            if (!res.ok || !data.found || !data.runner) {
                                if (tokenInput) tokenInput.value = '';
                                setLinkedState(false);
                                setMsg(data.message || @json(__('No registered runner account found for this email. You can enter details manually below.')), false);
                            } else {
                                if (fn && data.runner.firstName) { fn.value = data.runner.firstName; checkField(fn, true); }
                                if (ln && data.runner.lastName) { ln.value = data.runner.lastName; checkField(ln, true); }
                                if (tokenInput) tokenInput.value = data.runner.linkedToken || '';
                                setLinkedState(true, data.runner.maskedIdNumber || '');
                                setMsg((data.message || @json(__('Runner account linked!'))) + (data.runner.maskedIdNumber ? ` (${data.runner.maskedIdNumber})` : ''), true);
                            }
                        } catch {
                            setMsg(@json(__('Network error. Please try again.')), false);
                        } finally {
                            loadBtn.disabled = false;
                        }
                    });
                }
            });
        }

        // Attach listeners for dynamic selects
        document.querySelectorAll('.kfs-ticket-race-select').forEach(sel => {
            sel.addEventListener('change', e => {
                const tid = Number(sel.dataset.ticketId);
                const t = tickets.find(item => item.id === tid);
                if (t) {
                    t.race = sel.value;
                    t.kit = allRaces.find(r => r.slug === t.race)?.kits[0]?.code || '';
                    t.shirtSize = '';
                    renderTickets();
                    render();
                }
            });
        });

        document.querySelectorAll('.kfs-ticket-kit-select').forEach(sel => {
            sel.addEventListener('change', e => {
                const tid = Number(sel.dataset.ticketId);
                const t = tickets.find(item => item.id === tid);
                if (t) {
                    t.kit = sel.value;
                    t.shirtSize = '';
                    renderTickets();
                    render();
                }
            });
        });

        document.querySelectorAll('.kfs-ticket-size-select').forEach(sel => {
            sel.addEventListener('change', e => {
                const tid = Number(sel.dataset.ticketId);
                const t = tickets.find(item => item.id === tid);
                if (t) {
                    t.shirtSize = sel.value;
                    render();
                }
            });
        });

        // Wire remove ticket buttons (strictly extra tickets only, never Ticket #1)
        document.querySelectorAll('[data-remove-ticket]').forEach(btn => {
            btn.onclick = e => {
                e.preventDefault();
                const tid = Number(btn.dataset.removeTicket);
                if (!tid || tid === tickets[0]?.id) return;
                tickets = tickets.filter(item => item.id !== tid);
                renderTickets();
                render();
                window.kfsToast?.('{{ __('Remove ticket') }} ✓', 'info');
            };
        });
    }

    function render() {
        const ticket1 = tickets[0];
        const race1 = allRaces.find(r => r.slug === ticket1.race) || allRaces[0];
        if (!race1) return;
        tickets.forEach(t => { const r = allRaces.find(x => x.slug === t.race); if (!r?.kits.some(k => k.code === t.kit)) { t.kit = r?.kits[0]?.code || ''; t.shirtSize = ''; } });
        const kitName1 = kitLabel(ticket1);

        // Synchronize hidden inputs for ticket 1
        raceInput.value = ticket1.race;
        kitInput.value = ticket1.kit;
        shirtInput.value = ticket1.shirtSize;

        // Synchronize card 1 selection classes
        document.querySelectorAll('#race-options .race-select-card').forEach(item => {
            item.classList.toggle('selected', item.dataset.race === ticket1.race);
        });
        const kitOptions = document.getElementById('kit-options');
        kitOptions.innerHTML = race1.kits.map(k => `<button type="button" class="kit-select-card ${k.code === ticket1.kit ? 'selected' : ''}" data-kit="${escapeHtml(k.code)}"><span class="kit-check"><span class="radio-empty"></span></span><strong>${escapeHtml(k.label)}</strong><span class="kit-price">${price(k.price)}</span></button>`).join('');
        document.querySelectorAll('#shirt-size-panel .shirt-size-choice').forEach(btn => {
            btn.classList.toggle('size-active', btn.dataset.size === ticket1.shirtSize);
        });

        const full1 = !!selectedKit(ticket1)?.requires_shirt;
        document.getElementById('shirt-size-panel').hidden = !full1;
        document.getElementById('order-shirt-row').hidden = !full1;
        setText('order-shirt', ticket1.shirtSize || 'Not selected');
        setText('attendee-race-label-1', `${race1.distance} · ${kitName1}`);
        setText('ticket-price-1', price(getTicketPrice(ticket1)));

        // Calculate combined order total
        let baseTotal = 0;
        tickets.forEach(t => baseTotal += getTicketPrice(t));

        let discountAmount = 0;
        let finalTotal = baseTotal;

        if (appliedPromo) {
            if (appliedPromo.discount_type === 'percentage') {
                discountAmount = Math.round((baseTotal * Number(appliedPromo.discount_value)) / 100 * 100) / 100;
            } else {
                discountAmount = Math.min(baseTotal, Number(appliedPromo.discount_value));
            }
            finalTotal = Math.max(0, baseTotal - discountAmount);

            orderDiscountRow.hidden = false;
            orderPromoLabel.textContent = appliedPromo.code;
            orderDiscount.textContent = '- ' + price(discountAmount);
        } else {
            orderDiscountRow.hidden = true;
        }

        const formattedFinal = finalTotal === 0 ? '{{ __('FREE') }}' : price(finalTotal);
        const totalText = finalTotal === 0 ? '{{ __('FREE') }} (0 EGP)' : price(finalTotal);

        setText('summary-distance', race1.distance);
        setText('summary-race', race1.name);
        setText('summary-kit', kitName1);
        setText('summary-kit-subtitle', full1 ? '{{ __('T-shirt size required') }}' : '{{ __('Race kit') }}');
        setText('summary-price', formattedFinal);
        setText('order-distance', race1.distance);
        setText('order-distance-row', race1.distance);
        setText('order-race', race1.name);
        setText('order-race-row', race1.name);
        setText('order-kit-row', kitName1);
        setText('order-price', price(baseTotal));
        setText('order-total', totalText);
        setText('order-tickets-count', `${tickets.length} ${tickets.length === 1 ? 'Ticket' : 'Tickets'}`);

        // Update mobile dock
        setText('dock-race-label', `${tickets.length} ${tickets.length === 1 ? 'Ticket' : 'Tickets'} · ${race1.distance}`);
        setText('dock-price-value', formattedFinal);


        // Submit button text
        setText('submit-btn-text', finalTotal === 0 ? '{{ __('Complete free registration') }}' : `{{ __('Proceed to pay for all runners') }} (${formattedFinal})`);

        // Render Review itemized list in Step 3
        const reviewList = document.getElementById('review-runners-list');
        if (reviewList) {
            reviewList.innerHTML = '';
            tickets.forEach((t, i) => {
                const r = allRaces.find(item => item.slug === t.race) || allRaces[0];
                const kName = escapeHtml(kitLabel(t));
                const row = document.createElement('div');
                row.className = 'kfs-order-item-row';
                row.innerHTML = `
                    <div>
                        <strong>{{ __('Runner') }} #${i + 1}:</strong> <span id="review-runner-name-${i + 1}">—</span>
                        <div style="font-size:10px; color:#688075; margin-top:2px;">${r.name} (${r.distance}) · ${kName} ${t.shirtSize ? `· Size ${t.shirtSize}` : ''}</div>
                    </div>
                    <div style="display:flex; align-items:center; gap:10px;">
                        <b>${price(getTicketPrice(t))}</b>
                        ${i > 0 ? `<button type="button" class="kfs-ticket-remove-btn" data-remove-ticket="${t.id}" title="{{ __('Remove ticket') }}" style="padding:2px 8px; font-size:10px;">✕ {{ __('Remove') }}</button>` : ''}
                    </div>
                `;
                reviewList.appendChild(row);
            });
        }

        // Wire remove ticket buttons across all steps (strictly extra tickets only, never Ticket #1)
        document.querySelectorAll('[data-remove-ticket]').forEach(btn => {
            btn.onclick = e => {
                e.preventDefault();
                const tid = Number(btn.dataset.removeTicket);
                if (!tid || tid === tickets[0]?.id) return;
                tickets = tickets.filter(item => item.id !== tid);
                renderTickets();
                render();
                window.kfsToast?.('{{ __('Remove ticket') }} ✓', 'info');
            };
        });
    }

    // Add another ticket button click
    document.getElementById('add-runner-ticket-btn')?.addEventListener('click', () => {
        if (tickets.length >= 10) {
            window.kfsToast?.('Maximum 10 tickets per order', 'info');
            return;
        }
        const newId = Date.now();
        tickets.push({
            id: newId,
            race: allRaces[0]?.slug,
            kit: allRaces[0]?.kits[0]?.code || '',
            shirtSize: ''
        });
        renderTickets();
        render();
        window.kfsToast?.('{{ __('Add another runner') }} ✓', 'success');
    });

    // Stepper validations
    function validateStep1() {
        for (let i = 0; i < tickets.length; i++) {
            const t = tickets[i];
            if (!t.race) {
                window.kfsToast?.(`Please select a race for Runner #${i + 1}`, 'error');
                return false;
            }
            if (!selectedKit(t)) {
                window.kfsToast?.(@js(__('No registration option is available for this race.')), 'error');
                return false;
            }
            if (selectedKit(t)?.requires_shirt && !t.shirtSize) {
                window.kfsToast?.(`Please select T-shirt size for Runner #${i + 1}`, 'error');
                if (i === 0) {
                    document.getElementById('shirt-size-panel')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
                return false;
            }
        }
        return true;
    }

    function validateStep2() {
        let firstInvalid = null;

        // Validate each runner's details (Runner #1 is primary buyer & contact)
        for (let i = 0; i < tickets.length; i++) {
            const pfx = i === 0 ? '' : `-${i + 1}`;
            const runnerFields = [
                { id: `input-firstName${pfx}`, valid: el => el && el.value.trim().length >= 2 },
                { id: `input-lastName${pfx}`, valid: el => el && el.value.trim().length >= 2 },
            ];

            // Runner #1 also has email and phone
            if (i === 0) {
                runnerFields.push(
                    { id: 'input-email', valid: el => el && /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(el.value.trim()) },
                    { id: 'input-phone', valid: el => {
                        if (!el) return false;
                        const raw = el.value.replace(/\s+/g, '');
                        return /^(010|011|012|015)\d{8}$/.test(raw) || /^\+20(10|11|12|15)\d{8}$/.test(raw);
                    }}
                );
            }

            const isLinkedRunner = i > 0 && !!(document.getElementById(`input-linkedToken-${i + 1}`)?.value);
            if (!isLinkedRunner) {
                runnerFields.push(
                    { id: `input-birthDate${pfx}`, valid: el => {
                        if (!el || !el.value) return !requiredRunnerFields.includes('birthDate');
                        const d = new Date(el.value);
                        return !isNaN(d.getTime()) && d < new Date();
                    }},
                    { id: `input-gender${pfx}`, valid: el => el && (!!el.value || !requiredRunnerFields.includes('gender')) },
                    { id: `input-idNumber${pfx}`, valid: el => el && (el.value.trim().length >= 4 || (!el.value.trim() && !requiredRunnerFields.includes('idNumber'))) }
                );
            } else {
                // Ensure no stale red error styling remains on hidden/linked sensitive fields
                ['birthDate', 'gender', 'idNumber'].forEach(f => {
                    const el = document.getElementById(`input-${f}${pfx}`);
                    el?.classList.remove('is-invalid', 'is-valid');
                    el?.closest('.kfs-field-wrap')?.classList.remove('is-invalid', 'is-valid');
                });
            }

            for (const item of runnerFields) {
                const el = document.getElementById(item.id);
                if (!el) continue;
                const ok = item.valid(el);
                window.kfsSetFieldState?.(el, ok, true);
                if (!ok && !firstInvalid) firstInvalid = el;
            }
        }

        if (firstInvalid) {
            firstInvalid.focus();
            firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
            window.kfsToast?.('{{ __('Please check required fields') }}', 'error');
            return false;
        }

        // Update Review preview from Runner #1
        setText('review-buyer-name', `${document.getElementById('input-firstName')?.value || ''} ${document.getElementById('input-lastName')?.value || ''}`);
        setText('review-buyer-email', document.getElementById('input-email')?.value || '');
        setText('review-buyer-phone', document.getElementById('input-phone')?.value || '');

        tickets.forEach((t, i) => {
            const pfx = i === 0 ? '' : `-${i + 1}`;
            const fn = document.getElementById(`input-firstName${pfx}`)?.value || '';
            const ln = document.getElementById(`input-lastName${pfx}`)?.value || '';
            setText(`review-runner-name-${i + 1}`, `${fn} ${ln}`);
        });

        return true;
    }

    function setStep(step) {
        if (step > currentStep) {
            if (currentStep === 1 && !validateStep1()) return;
            if (currentStep === 2 && !validateStep2()) return;
        }

        currentStep = step;

        const progressEl = document.getElementById('stepper-progress-bar');
        if (progressEl) {
            progressEl.style.width = step === 1 ? '33.33%' : (step === 2 ? '66.66%' : '100%');
        }

        for (let i = 1; i <= 3; i++) {
            const btn = document.getElementById(`step-btn-${i}`);
            if (!btn) continue;
            btn.classList.toggle('active', i === step);
            btn.classList.toggle('completed', i < step);
            const badge = btn.querySelector('.kfs-step-badge');
            if (badge) badge.textContent = i < step ? '✓' : String(i);
        }

        document.querySelectorAll('.kfs-step-view').forEach(view => {
            view.classList.toggle('active', Number(view.dataset.stepView) === step);
        });

        const dockText = document.getElementById('dock-action-text');
        if (dockText) {
            if (step === 1) dockText.textContent = @js(__('Next: Runner details'));
            else if (step === 2) dockText.textContent = invitationRequired ? @js(__('Next: Review')) : @js(__('Next: Review & pay'));
            else dockText.textContent = invitationRequired ? @js(__('Complete free registration')) : @js(__('Proceed to pay for all runners'));
        }

        const formEl = document.getElementById('runner-form');
        if (formEl) formEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    // Step navigations
    document.querySelectorAll('.kfs-step-item').forEach(btn => {
        btn.addEventListener('click', () => setStep(Number(btn.dataset.stepTarget)));
    });

    document.getElementById('step-1-next-btn')?.addEventListener('click', () => setStep(2));
    document.getElementById('step-2-back-btn')?.addEventListener('click', () => setStep(1));
    document.getElementById('step-2-next-btn')?.addEventListener('click', () => setStep(3));
    document.getElementById('step-3-back-btn')?.addEventListener('click', () => setStep(2));
    document.getElementById('edit-buyer-btn')?.addEventListener('click', () => setStep(2));

    document.getElementById('dock-action-btn')?.addEventListener('click', () => {
        if (currentStep === 1) setStep(2);
        else if (currentStep === 2) setStep(3);
        else document.getElementById('runner-form')?.requestSubmit();
    });

    // Card 1 selectors
    document.querySelectorAll('#race-options .race-select-card').forEach(item => {
        item.addEventListener('click', () => {
            tickets[0].race = item.dataset.race;
            render();
            if (appliedPromo) validatePromo(appliedPromo.code);
        });
    });

    document.getElementById('kit-options').addEventListener('click', event => {
        const item = event.target.closest('.kit-select-card');
        if (item) {
            tickets[0].kit = item.dataset.kit;
            tickets[0].shirtSize = '';
            render();
            if (appliedPromo) validatePromo(appliedPromo.code);
        }
    });

    document.querySelectorAll('#shirt-size-panel .shirt-size-choice').forEach(btn => {
        btn.addEventListener('click', () => {
            tickets[0].shirtSize = btn.dataset.size;
            shirtInput.value = btn.dataset.size;
            document.querySelectorAll('#shirt-size-panel .shirt-size-choice').forEach(item => item.classList.toggle('size-active', item === btn));
            document.getElementById('shirt-size-hint').hidden = true;
            render();
        });
    });

    // Promo code validation
    async function validatePromo(code) {
        if (!code || !code.trim()) return;
        let baseTotal = 0;
        tickets.forEach(t => baseTotal += getTicketPrice(t));

        applyPromoBtn.disabled = true;
        applyPromoBtn.textContent = 'Checking…';
        promoFeedback.hidden = false;
        promoFeedback.style.color = '#0284c7';
        promoFeedback.textContent = 'Validating code…';

        try {
            const token = document.querySelector('meta[name="csrf-token"]')?.content;
            const res = await fetch('{{ route('promo-codes.validate') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token || ''
                },
                body: JSON.stringify({
                    code: code.trim(),
                    total: baseTotal,
                    race: tickets[0].race,
                    kit: tickets[0].kit,
                    event: @json($event?->slug)
                })
            });

            const data = await res.json();
            if (!res.ok || !data.valid) {
                throw new Error(data.message || 'Invalid promo code');
            }

            appliedPromo = data;
            appliedPromoHidden.value = data.code;
            promoInput.value = data.code;
            promoInput.readOnly = true;
            applyPromoBtn.hidden = true;
            removePromoBtn.hidden = false;
            promoFeedback.style.color = '#047857';
            promoFeedback.textContent = '✓ ' + data.message;
            window.kfsToast?.(data.message, 'success');
            render();
        } catch (err) {
            appliedPromo = null;
            appliedPromoHidden.value = '';
            promoInput.readOnly = false;
            applyPromoBtn.hidden = false;
            applyPromoBtn.disabled = false;
            applyPromoBtn.textContent = 'Apply';
            removePromoBtn.hidden = true;
            promoFeedback.style.color = '#dc2626';
            promoFeedback.textContent = '✕ ' + err.message;
            window.kfsToast?.(err.message, 'error');
            render();
        } finally {
            applyPromoBtn.disabled = false;
            applyPromoBtn.textContent = 'Apply';
        }
    }

    function removePromo() {
        appliedPromo = null;
        appliedPromoHidden.value = '';
        promoInput.value = '';
        promoInput.readOnly = false;
        promoFeedback.hidden = true;
        promoFeedback.textContent = '';
        applyPromoBtn.hidden = false;
        applyPromoBtn.disabled = false;
        applyPromoBtn.textContent = 'Apply';
        removePromoBtn.hidden = true;
        window.kfsToast?.('Promo code removed', 'info');
        render();
    }

    applyPromoBtn?.addEventListener('click', () => validatePromo(promoInput.value));
    promoInput?.addEventListener('keydown', e => {
        if (e.key === 'Enter') {
            e.preventDefault();
            validatePromo(promoInput.value);
        }
    });
    removePromoBtn?.addEventListener('click', removePromo);

    // Team select handling
    const teamSelect = document.getElementById('team-name-select');
    const otherTeamWrap = document.getElementById('other-team-wrap');
    const otherTeamInput = document.getElementById('other-team-input');

    teamSelect?.addEventListener('change', () => {
        if (teamSelect.value === 'Other') {
            if (otherTeamWrap) otherTeamWrap.style.display = 'block';
            otherTeamInput?.focus();
        } else {
            if (otherTeamWrap) otherTeamWrap.style.display = 'none';
        }
    });

    if (teamSelect?.value === 'Other' && otherTeamWrap) {
        otherTeamWrap.style.display = 'block';
    }

    @if ($canUseSavedRunnerDetails)
        const profileButton = document.getElementById('use-saved-runner-details');
        profileButton.addEventListener('click', async () => {
            profileButton.disabled = true;
            setText('saved-runner-details-result', @js(__('Loading your runner details…')));

            try {
                const response = await fetch(@js(route('runner.registration-details', absolute: false)), {
                    headers: { Accept: 'application/json' },
                    cache: 'no-store',
                });

                if (!response.ok) throw new Error('Could not load runner details');

                const details = await response.json();
                let filled = false;
                for (const field of ['firstName', 'lastName', 'email', 'phone', 'birthDate', 'gender', 'idNumber']) {
                    const input = document.getElementById('input-' + field);
                    if (input.value.trim() || !details[field]) continue;

                    input.value = details[field];
                    input.dispatchEvent(new Event(input.matches('select, input[type="date"]') ? 'change' : 'input', { bubbles: true }));
                    filled = filled || Boolean(input.value);
                }

                if (teamSelect && !teamSelect.value && details.teamName) {
                    const teamIsListed = [...teamSelect.options].some(option => option.value === details.teamName);
                    teamSelect.value = teamIsListed ? details.teamName : 'Other';
                    if (!teamIsListed && otherTeamInput) otherTeamInput.value = details.teamName;
                    teamSelect.dispatchEvent(new Event('change', { bubbles: true }));
                    filled = filled || Boolean(teamSelect.value);
                }

                setText('saved-runner-details-result', filled
                    ? @js(__('Runner details added from your account.'))
                    : @js(__('Your current entries were kept.')));
            } catch {
                setText('saved-runner-details-result', @js(__('Could not load your saved details. Try again or enter them manually.')));
            } finally {
                profileButton.disabled = false;
            }
        });
    @endif

    // Form submit check
    document.getElementById('runner-form')?.addEventListener('submit', event => {
        if (!validateStep1()) {
            event.preventDefault();
            setStep(1);
            return;
        }
        if (!validateStep2()) {
            event.preventDefault();
            setStep(2);
            return;
        }

        // Custom team override if Other selected
        if (teamSelect?.value === 'Other' && otherTeamInput?.value.trim()) {
            let customTeamHidden = document.getElementById('hidden-custom-team-input');
            if (!customTeamHidden) {
                customTeamHidden = document.createElement('input');
                customTeamHidden.type = 'hidden';
                customTeamHidden.id = 'hidden-custom-team-input';
                customTeamHidden.name = 'teamName';
                document.getElementById('runner-form').appendChild(customTeamHidden);
            }
            customTeamHidden.value = otherTeamInput.value.trim();
            teamSelect.disabled = true;
        }

        // If multiple tickets, ensure runner[0] & buyer inputs are populated
        let hiddenContainer = document.getElementById('hidden-runner-0-inputs');
        if (tickets.length > 1) {
            if (!hiddenContainer) {
                hiddenContainer = document.createElement('div');
                hiddenContainer.id = 'hidden-runner-0-inputs';
                document.getElementById('runner-form').appendChild(hiddenContainer);
            }
            const firstRunner = Object.fromEntries(
                ['firstName', 'lastName', 'email', 'phone', 'birthDate', 'gender', 'idNumber']
                    .map(field => [field, document.getElementById('input-' + field)?.value || ''])
            );
            const runnerFields = {
                ...firstRunner,
                race: tickets[0].race,
                kit: tickets[0].kit,
                shirtSize: tickets[0].shirtSize || ''
            };
            const fields = [
                ...Object.entries(runnerFields).map(([key, value]) => ['runners[0][' + key + ']', value]),
                ['buyerFirstName', firstRunner.firstName],
                ['buyerLastName', firstRunner.lastName],
                ['buyerEmail', firstRunner.email],
                ['buyerPhone', firstRunner.phone]
            ];
            hiddenContainer.replaceChildren(...fields.map(([name, value]) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = name;
                input.value = value;
                return input;
            }));

            const r1File = document.getElementById('runner-1-doc-file');
            if (r1File) {
                r1File.name = 'runners[0][idFile]';
            }
        } else {
            if (hiddenContainer) {
                hiddenContainer.remove();
            }
            const r1File = document.getElementById('runner-1-doc-file');
            if (r1File) {
                r1File.name = 'idFile';
            }
        }
    });

    // Delegated file upload listener for all runner document inputs
    document.addEventListener('change', event => {
        if (event.target && event.target.classList.contains('kfs-runner-doc-file')) {
            const input = event.target;
            const targetId = input.dataset.runnerTarget;
            const label = document.getElementById(targetId);
            if (label) {
                if (input.files && input.files.length > 0) {
                    const file = input.files[0];
                    if (file.size > 2 * 1024 * 1024) {
                        alert('{{ __('File is too large. Maximum size is 2 MB.') }}');
                        input.value = '';
                        label.textContent = '{{ __('Upload ID / passport (optional)') }}';
                        label.style.color = '';
                        return;
                    }
                    const sizeKb = Math.round(file.size / 1024);
                    const sizeStr = sizeKb > 1024 ? (sizeKb / 1024).toFixed(1) + ' MB' : sizeKb + ' KB';
                    label.textContent = `✓ ${file.name} (${sizeStr})`;
                    label.style.color = '#064b3e';
                } else {
                    label.textContent = '{{ __('Upload ID / passport (optional)') }}';
                    label.style.color = '';
                }
            }
        }
    });

    renderTickets();
    render();
    setStep(currentStep);

    // Check return reference
    const params = new URLSearchParams(window.location.search);
    const reference = params.get('customerReference') || params.get('reference') || @json($returnReference ?? session('payment_reference'));
    if (reference) {
        const voucherText = {
            fawryTitle: @js(__('Fawry payment number ready')),
            fawryLabel: @js(__('Fawry payment number')),
            fawryInstructions: @js(__('Use this number to complete your payment through Fawry. Your registration will update after EasyKash confirms the payment.')),
            cashTitle: @js(__('Cash payment code ready')),
            cashLabel: @js(__('Cash payment code')),
            cashInstructions: @js(__('Use this code with the cash provider selected on EasyKash. Your registration will update after payment confirmation.')),
            checkingTitle: @js(__('Checking payment status')),
            pendingDescription: @js(__('Your registration is saved. If you selected Fawry, its payment number will appear here when EasyKash provides it. Keep your registration reference.')),
            voucherReady: @js(__('Complete payment using the code below. Your registration status updates after EasyKash confirms payment.')),
            expiry: @js(__('Voucher expires')),
        };
        const form = document.getElementById('runner-form');
        form.hidden = true;
        const panel = document.getElementById('cash-voucher-panel');
        const banner = document.getElementById('payment-return-message');
        panel.hidden = false; banner.hidden = false;
        banner.textContent = invitationRequired ? @js(__('Checking your registration.')) : 'You are back from EasyKash. We are checking payment confirmation securely.';
        setText('payment-reference', reference);

        const check = async () => {
            try {
                const response = await fetch(`/api/registrations/${encodeURIComponent(reference)}/payment-status`, { headers: { Accept: 'application/json' } });
                const body = await response.json();
                if (!response.ok) throw new Error(body.message || 'Unable to check payment.');
                const payment = body.data;

                if (payment.status === 'paid') {
                    panel.classList.remove('cash-voucher-pending'); panel.classList.add('cash-voucher-paid');
                    setText('payment-title', invitationRequired ? @js(__('Registration confirmed')) : 'Payment confirmed');
                    setText('payment-description', invitationRequired ? @js(__('Your free registration is complete.')) : (payment.team ? `EasyKash confirmed payment for ${payment.team.name} (${payment.team.member_count} runners). Your group registration is complete.` : 'EasyKash confirmed your payment. Your registration is complete.'));
                    setText('payment-status', invitationRequired ? @js(__('Confirmed')) : 'Paid');
                } else if (['failed', 'refunded'].includes(payment.status)) {
                    panel.classList.remove('cash-voucher-pending'); panel.classList.add('cash-voucher-failed');
                    setText('payment-title', 'Payment not completed');
                    setText('payment-description', 'Contact the race team with your reference if you need help.');
                    setText('payment-status', 'Not completed');
                } else {
                    const method = `${payment.provider || ''} ${payment.payment_method || ''}`.toLowerCase();
                    const isFawry = method.includes('fawry');
                    setText('payment-title', payment.voucher ? (isFawry ? voucherText.fawryTitle : voucherText.cashTitle) : voucherText.checkingTitle);
                    setText('payment-description', payment.voucher ? voucherText.voucherReady : voucherText.pendingDescription);
                    setText('payment-status', payment.voucher ? 'Waiting for payment' : 'Confirming');
                    if (payment.voucher) {
                        document.getElementById('voucher-box').hidden = false;
                        setText('voucher-label', isFawry ? voucherText.fawryLabel : voucherText.cashLabel);
                        setText('voucher-value', payment.voucher);
                        setText('voucher-instructions', isFawry ? voucherText.fawryInstructions : voucherText.cashInstructions);
                        const expiry = document.getElementById('voucher-expiry');
                        expiry.hidden = !payment.expiry_date;
                        if (payment.expiry_date) setText('voucher-expiry', `${voucherText.expiry}: ${payment.expiry_date}`);
                    }
                }
            } catch (error) {
                setText('payment-title', 'Payment status is being checked');
                setText('payment-description', 'We could not load the latest status. Keep this reference and refresh this page shortly.');
            }
        };

        document.getElementById('copy-voucher')?.addEventListener('click', function() {
            window.kfsCopy(document.getElementById('voucher-value').textContent, this);
        });
        check(); window.setInterval(check, 10000);
    }
})();
</script>
@endpush
