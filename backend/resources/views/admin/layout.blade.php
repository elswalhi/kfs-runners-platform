<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <title>@yield('title', 'KFS Runners Race Control')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800;900&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/kfs-admin-stitch.css') }}">
    <link rel="stylesheet" href="{{ asset('css/kfs-blade.css') }}">
    <style>
        [dir="rtl"] body {
            font-family: 'Cairo', 'Plus Jakarta Sans', sans-serif;
            direction: rtl;
            text-align: right;
        }
        [dir="rtl"] .stitch-sidebar {
            left: auto;
            right: 0;
            border-right: none;
            border-left: 1px solid var(--st-border);
        }
        [dir="rtl"] .stitch-main {
            margin-inline: 0;
        }
        @media (max-width: 860px) {
            [dir="rtl"] .stitch-sidebar {
                left: auto;
                right: 0;
                transform: translateX(100%);
            }
            [dir="rtl"] .stitch-sidebar.mobile-open {
                transform: translateX(0);
            }
            [dir="rtl"] .stitch-main {
                margin-inline: 0;
            }
        }
        [dir="rtl"] .stitch-search-wrapper svg {
            left: auto;
            right: 14px;
        }
        [dir="rtl"] .stitch-nav-badge {
            margin-left: 0;
            margin-right: auto;
        }
        [dir="rtl"] .stitch-table th, [dir="rtl"] .stitch-table td {
            text-align: right;
        }
    </style>
    @stack('styles')
    <link rel="stylesheet" href="{{ asset('css/kfs-admin-pages.css') }}">
</head>
<body>
@if(request()->boolean('embedded') && request()->routeIs('admin.registrations.show'))
<style>.stitch-sidebar,.stitch-topbar{display:none!important}.stitch-main{margin:0!important;width:100%!important}.stitch-content{padding:20px!important}</style>
<base target="_top">
@endif
<div class="stitch-app">
    <!-- Stitch Sidebar -->
    <aside class="stitch-sidebar" id="stitch-sidebar">
        <a href="{{ route(match(auth()->user()->role) { 'volunteer' => 'admin.race-day', 'event_manager' => 'admin.events.index', 'finance' => 'admin.payments', 'store_manager' => 'admin.shop.index', default => 'admin.dashboard' }) }}" class="stitch-brand">
            <span class="stitch-brand-mark">
                <img class="stitch-brand-logo-image" src="{{ asset('images/kfs-runners-logo.png') }}" alt="KFS Runners">
                <span class="stitch-brand-badge">{{ __('RACE CONTROL') }}</span>
            </span>
        </a>

        <nav class="stitch-nav-group" aria-label="{{ __('Navigation') }}">
            @if(auth()->user()->role === 'volunteer')
            <a class="stitch-nav-item active" href="{{ route('admin.race-day') }}">🏁 <span>{{ __('Race day') }}</span></a>
            @elseif(auth()->user()->role === 'event_manager')
            <a class="stitch-nav-item" href="{{ route('admin.events.index') }}">🏃 <span>{{ __('My events') }}</span></a><a class="stitch-nav-item" href="{{ route('admin.race-day') }}">🏁 <span>{{ __('Race day') }}</span></a>
            @elseif(auth()->user()->role === 'finance')
            <a class="stitch-nav-item" href="{{ route('admin.payments') }}">💳 {{ __('Race payments') }}</a><a class="stitch-nav-item" href="{{ route('admin.shop.orders') }}">🛍 {{ __('Store orders') }}</a><a class="stitch-nav-item" href="{{ route('admin.shop.sales') }}">📊 {{ __('Store sales') }}</a><a class="stitch-nav-item" href="{{ route('admin.bus.index') }}">🚌 {{ __('Bus bookings') }}</a>
            @elseif(auth()->user()->role === 'store_manager')
            <a class="stitch-nav-item" href="{{ route('admin.shop.index') }}">🛍 {{ __('Products') }}</a><a class="stitch-nav-item" href="{{ route('admin.shop.orders') }}">{{ __('Orders') }}</a><a class="stitch-nav-item" href="{{ route('admin.shop.sales') }}">{{ __('Sales') }}</a>
            @else
            <a class="stitch-nav-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">⌂ <span>{{ __('Dashboard') }}</span></a>
            <details class="admin-nav-section" @if(request()->routeIs('admin.events*', 'admin.registrations*', 'admin.pricing*', 'admin.races*', 'admin.age-groups*', 'admin.promo-codes*', 'admin.team-import*')) open @endif>
                <summary>🏃 {{ __('Events') }}</summary>
                <a class="stitch-nav-item" href="{{ route('admin.events.index') }}">{{ __('All events') }}</a>
                <a class="stitch-nav-item" href="{{ route('admin.registrations') }}">{{ __('Participants') }}</a>
                <a class="stitch-nav-item" href="{{ route('admin.race-day') }}">{{ __('Race day') }}</a>
                <a class="stitch-nav-item" href="{{ route('admin.pricing') }}">{{ __('Race & Pricing') }}</a>
                <a class="stitch-nav-item" href="{{ route('admin.races') }}">{{ __('Race Categories') }}</a>
                <a class="stitch-nav-item" href="{{ route('admin.age-groups') }}">{{ __('Age Groups') }}</a>
                <a class="stitch-nav-item" href="{{ route('admin.promo-codes') }}">{{ __('Promo Codes') }}</a>
                <a class="stitch-nav-item" href="{{ route('admin.team-import') }}">{{ __('Team Excel Import') }}</a>
            </details>
            <details class="admin-nav-section" @if(request()->routeIs('admin.shop.*')) open @endif><summary>🛍 {{ __('Store') }}</summary>
                <a class="stitch-nav-item" href="{{ route('admin.shop.index') }}">{{ __('Products') }}</a><a class="stitch-nav-item" href="{{ route('admin.shop.orders') }}">{{ __('Orders') }}</a><a class="stitch-nav-item" href="{{ route('admin.shop.sales') }}">{{ __('Sales') }}</a>
            </details>
            <details class="admin-nav-section" @if(request()->routeIs('admin.bus.*')) open @endif><summary>🚌 {{ __('Transportation') }}</summary><a class="stitch-nav-item" href="{{ route('admin.bus.index') }}">{{ __('Zayed bus bookings') }}</a></details>
            <details class="admin-nav-section" @if(request()->routeIs('admin.payments')) open @endif><summary>💳 {{ __('Finance') }}</summary><a class="stitch-nav-item" href="{{ route('admin.payments') }}">{{ __('Race payments') }}</a><a class="stitch-nav-item" href="{{ route('admin.shop.sales') }}">{{ __('Store sales') }}</a></details>
            <details class="admin-nav-section" @if(request()->routeIs('admin.site-media*', 'admin.localization*')) open @endif><summary>🌐 {{ __('Website') }}</summary><a class="stitch-nav-item" href="{{ route('admin.site-media') }}">{{ __('Website Images') }}</a><a class="stitch-nav-item" href="{{ route('admin.localization') }}">{{ __('Localization') }}</a></details>
            <details class="admin-nav-section" @if(request()->routeIs('admin.event-settings*', 'admin.qr-settings*', 'admin.staff*', 'admin.identity-corrections*')) open @endif><summary>⚙ {{ __('Settings') }}</summary><a class="stitch-nav-item" href="{{ route('admin.staff.index') }}">{{ __('Race day staff') }}</a><a class="stitch-nav-item" href="{{ route('admin.identity-corrections.index') }}">{{ __('Identity corrections') }}</a><a class="stitch-nav-item" href="{{ route('admin.event-settings') }}">{{ __('Race Date & Countdown') }}</a><a class="stitch-nav-item" href="{{ route('admin.qr-settings') }}">{{ __('Runner QR Settings') }}</a></details>
            @endif
        </nav>
        <style>.admin-nav-section summary{cursor:pointer;list-style:none;padding:13px 14px;font-weight:700;color:#214a40}.admin-nav-section summary::after{content:'⌄';float:right}.admin-nav-section .stitch-nav-item{padding-inline-start:34px;font-size:13px}.admin-nav-section[open] summary{color:#005546}.event-browser-card[hidden]{display:none}</style>

        <div class="stitch-sidebar-footer">
            <div class="stitch-user-card">
                <div class="stitch-user-avatar">
                    {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
                </div>
                <div class="stitch-user-meta">
                    <span class="stitch-user-name">{{ auth()->user()->name }}</span>
                    <span class="stitch-user-role">{{ __(ucfirst(str_replace('_', ' ', auth()->user()->role))) }}</span>
                </div>
                <form method="POST" action="{{ route('admin.logout') }}" style="margin: 0;">
                    @csrf
                    <button class="stitch-logout-btn" type="submit" title="{{ __('Sign out') }}">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/></svg>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <!-- Main Content Area -->
    <div class="stitch-main">
        <!-- Top Navigation Bar -->
        <header class="stitch-topbar">
            <div class="stitch-topbar-left">
                <button class="stitch-mobile-toggle" id="stitch-toggle" aria-label="Toggle Navigation">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="20" y1="18" y2="18"/></svg>
                </button>
                <div class="stitch-breadcrumb">
                    <span>KFS Runners</span>
                    <span class="sep">/</span>
                    <strong>@yield('section', __('Race Control'))</strong>
                </div>
            </div>

            <div class="stitch-topbar-right">
                <!-- Language Switcher in Admin Topbar -->
                <a href="{{ route('locale.switch', app()->getLocale() === 'ar' ? 'en' : 'ar') }}" class="stitch-status-pill" style="text-decoration:none; color:inherit; font-weight:700; gap:6px; cursor:pointer;" title="Change language">
                    <span>{{ app()->getLocale() === 'ar' ? '🇬🇧 English' : '🇪🇬 العربية' }}</span>
                </a>

                <div class="stitch-status-pill">
                    <span class="stitch-status-dot"></span>
                    <span>EasyKash payment provider</span>
                </div>

                <a href="{{ route('home') }}" target="_blank" class="stitch-btn-icon" title="View Public Website">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/></svg>
                </a>
            </div>
        </header>

        <!-- Page Content -->
        <div class="stitch-content">
            @if(session('success'))
                <div class="admin-inline-success" style="display: flex; align-items: center; gap: 8px; margin-bottom: 20px;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="admin-inline-error" style="margin-bottom: 20px;">
                    {{ $errors->first() }}
                </div>
            @endif

            @yield('content')
        </div>
    </div>
</div>

<script>
    const toggleBtn = document.getElementById('stitch-toggle');
    const sidebar = document.getElementById('stitch-sidebar');
    if (toggleBtn && sidebar) {
        toggleBtn.addEventListener('click', () => {
            sidebar.classList.toggle('mobile-open');
        });
    }
</script>
@stack('scripts')
</body>
</html>
