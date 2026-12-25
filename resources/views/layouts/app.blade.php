<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="notifications-feed" content="{{ route('notifications.feed') }}">
    <title>@yield('title', __('ui.nav.dashboard')) | BrandBondhu</title>
    <link rel="stylesheet" href="{{ asset('css/brandbondhu.css') }}">
    @stack('head')
    <script src="{{ asset('js/brandbondhu.js') }}" defer></script>
</head>
<body>
@php($me = auth()->user())
@php($locale = app()->getLocale())
<div class="shell">
    <aside class="sidebar">
        <a class="brand-logo" href="{{ route('dashboard') }}"><span class="mark">B</span> BrandBondhu</a>

        <nav class="nav-group">
            <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}"><x-icon name="home"/> {{ __('ui.nav.dashboard') }}</a>
            <a class="nav-link {{ request()->routeIs('notifications.*') ? 'active' : '' }}" href="{{ route('notifications.index') }}">
                <x-icon name="bell"/> {{ __('ui.nav.notifications') }} <span class="count" data-notif-side-count hidden>0</span>
            </a>
        </nav>

        @if ($me->hasPermission('brand_kit') || $me->hasPermission('style_guide') || $me->hasPermission('content') || $me->hasPermission('seo') || $me->hasPermission('banners'))
            <nav class="nav-group">
                <div class="nav-label">{{ __('ui.nav.branding') }}</div>
                @can('brand_kit')
                    <a class="nav-link {{ request()->routeIs('brand-kits.*') ? 'active' : '' }}" href="{{ route('brand-kits.index') }}"><x-icon name="palette"/> {{ __('ui.nav.brand_kits') }}</a>
                @endcan
                @can('style_guide')
                    <a class="nav-link {{ request()->routeIs('style-guides.*') ? 'active' : '' }}" href="{{ route('style-guides.index') }}"><x-icon name="book"/> {{ __('ui.nav.style_guide') }}</a>
                @endcan
                @can('content')
                    <a class="nav-link {{ request()->routeIs('posts.*') ? 'active' : '' }}" href="{{ route('posts.index') }}"><x-icon name="calendar"/> {{ __('ui.nav.content') }}</a>
                @endcan
                @can('seo')
                    <a class="nav-link {{ request()->routeIs('seo.*') ? 'active' : '' }}" href="{{ route('seo.index') }}"><x-icon name="hash"/> {{ __('ui.nav.seo') }}</a>
                @endcan
                @can('banners')
                    <a class="nav-link {{ request()->routeIs('banners.*') ? 'active' : '' }}" href="{{ route('banners.index') }}"><x-icon name="image"/> {{ __('ui.nav.banners') }}</a>
                @endcan
            </nav>
        @endif

        @if ($me->hasPermission('products') || $me->hasPermission('orders') || $me->hasPermission('analytics'))
            <nav class="nav-group">
                <div class="nav-label">{{ __('ui.nav.commerce') }}</div>
                @can('products')
                    <a class="nav-link {{ request()->routeIs('products.*') ? 'active' : '' }}" href="{{ route('products.index') }}"><x-icon name="box"/> {{ __('ui.nav.products') }}</a>
                @endcan
                @can('orders')
                    <a class="nav-link {{ request()->routeIs('orders.*') ? 'active' : '' }}" href="{{ route('orders.index') }}"><x-icon name="cart"/> {{ __('ui.nav.orders') }}</a>
                    <a class="nav-link {{ request()->routeIs('customers.*') ? 'active' : '' }}" href="{{ route('customers.index') }}"><x-icon name="users"/> {{ __('ui.nav.customers') }}</a>
                    <a class="nav-link {{ request()->routeIs('coupons.*') ? 'active' : '' }}" href="{{ route('coupons.index') }}"><x-icon name="tag"/> {{ __('ui.nav.coupons') }}</a>
                @endcan
                @can('analytics')
                    <a class="nav-link {{ request()->routeIs('analytics.*') ? 'active' : '' }}" href="{{ route('analytics.index') }}"><x-icon name="chart"/> {{ __('ui.nav.analytics') }}</a>
                    <a class="nav-link {{ request()->routeIs('best-times.*') ? 'active' : '' }}" href="{{ route('best-times.index') }}"><x-icon name="clock"/> {{ __('ui.nav.best_times') }}</a>
                @endcan
            </nav>
        @endif

        @can('marketplace')
            <nav class="nav-group">
                <div class="nav-label">{{ __('ui.nav.marketplace') }}</div>
                <a class="nav-link {{ request()->routeIs('marketplace.designers') ? 'active' : '' }}" href="{{ route('marketplace.designers') }}"><x-icon name="star"/> {{ __('ui.nav.designers') }}</a>
                <a class="nav-link {{ request()->routeIs('marketplace.jobs.*') ? 'active' : '' }}" href="{{ route('marketplace.jobs.index') }}"><x-icon name="briefcase"/> {{ __('ui.nav.jobs') }}</a>
            </nav>
        @endcan

        <nav class="nav-group">
            <div class="nav-label">{{ __('ui.nav.workspace') }}</div>
            @can('shop')
                <a class="nav-link {{ request()->routeIs('shop.*') ? 'active' : '' }}" href="{{ route('shop.edit') }}"><x-icon name="store"/> {{ __('ui.nav.shop') }}</a>
            @endcan
            @can('portfolio')
                <a class="nav-link {{ request()->routeIs('portfolio.*') ? 'active' : '' }}" href="{{ route('portfolio.edit') }}"><x-icon name="briefcase"/> {{ __('ui.nav.portfolio') }}</a>
            @endcan
            @can('team')
                <a class="nav-link {{ request()->routeIs('team.*') ? 'active' : '' }}" href="{{ route('team.index') }}"><x-icon name="users"/> {{ __('ui.nav.team') }}</a>
            @endcan
            @can('billing')
                <a class="nav-link {{ request()->routeIs('billing.index', 'checkout.*') ? 'active' : '' }}" href="{{ route('billing.index') }}"><x-icon name="card"/> {{ __('ui.nav.billing') }}</a>
                <a class="nav-link {{ request()->routeIs('billing.transactions', 'invoices.*') ? 'active' : '' }}" href="{{ route('billing.transactions') }}"><x-icon name="receipt"/> {{ __('ui.nav.transactions') }}</a>
            @endcan
            <a class="nav-link {{ request()->routeIs('support.*') ? 'active' : '' }}" href="{{ route('support.index') }}"><x-icon name="lifebuoy"/> {{ __('ui.nav.support') }}</a>
            <a class="nav-link {{ request()->routeIs('account.*') ? 'active' : '' }}" href="{{ route('account.edit') }}"><x-icon name="user"/> {{ __('ui.nav.account') }}</a>
        </nav>

        @if ($me->hasRole('admin'))
            <nav class="nav-group">
                <div class="nav-label">{{ __('ui.nav.admin') }}</div>
                <a class="nav-link {{ request()->routeIs('admin.analytics') ? 'active' : '' }}" href="{{ route('admin.analytics') }}"><x-icon name="chart"/> {{ __('ui.nav.platform_analytics') }}</a>
                <a class="nav-link {{ request()->routeIs('admin.users') ? 'active' : '' }}" href="{{ route('admin.users') }}"><x-icon name="users"/> {{ __('ui.nav.users') }}</a>
                <a class="nav-link {{ request()->routeIs('admin.roles') ? 'active' : '' }}" href="{{ route('admin.roles') }}"><x-icon name="shield"/> {{ __('ui.nav.roles') }}</a>
                <a class="nav-link {{ request()->routeIs('admin.plans*') ? 'active' : '' }}" href="{{ route('admin.plans') }}"><x-icon name="sliders"/> {{ __('ui.nav.plans') }}</a>
                <a class="nav-link {{ request()->routeIs('admin.disputes*') ? 'active' : '' }}" href="{{ route('admin.disputes') }}"><x-icon name="alert"/> {{ __('ui.nav.disputes') }}</a>
                <a class="nav-link {{ request()->routeIs('admin.tickets*') ? 'active' : '' }}" href="{{ route('admin.tickets') }}"><x-icon name="lifebuoy"/> {{ __('ui.nav.tickets') }}</a>
                <a class="nav-link {{ request()->routeIs('admin.faqs*') ? 'active' : '' }}" href="{{ route('admin.faqs') }}"><x-icon name="help"/> {{ __('ui.nav.faqs') }}</a>
            </nav>
        @endif

        @if ($creditMeter)
            <div class="sidebar-foot">
                <div class="meter-label"><span>{{ __('ui.topbar.ai_credits') }}</span><strong data-sidebar-credits>{{ $creditMeter['credits'] }}</strong></div>
                <div class="meter {{ $creditMeter['low'] ? 'low' : '' }}"><span style="width: {{ $creditMeter['percent'] }}%"></span></div>
                <div class="meter-label" style="margin-top:6px"><span>{{ $creditMeter['plan'] }} {{ __('ui.topbar.plan') }}</span>
                    @can('billing')<a href="{{ route('billing.index') }}" style="color:#a5b4fc">{{ __('ui.topbar.top_up') }}</a>@endcan
                </div>
            </div>
        @endif
    </aside>

    <div class="main">
        <header class="topbar">
            <button type="button" class="icon-btn menu-btn" data-toggle-sidebar aria-label="Open menu"><x-icon name="menu"/></button>
            <div class="title">@yield('title', __('ui.nav.dashboard'))</div>

            <form method="POST" action="{{ route('locale.update') }}" class="inline">
                @csrf
                <input type="hidden" name="locale" value="{{ $locale === 'bn' ? 'en' : 'bn' }}">
                <button type="submit" class="btn btn-secondary btn-sm" title="Switch language">
                    <x-icon name="globe"/> {{ $locale === 'bn' ? 'English' : 'বাংলা' }}
                </button>
            </form>

            <div class="notif" data-notif>
                <button type="button" class="icon-btn" data-notif-toggle aria-label="Notifications">
                    <x-icon name="bell"/><span class="dot" data-notif-count hidden>0</span>
                </button>
                <div class="notif-panel" data-notif-panel hidden>
                    <div class="notif-head">
                        <strong>{{ __('ui.nav.notifications') }}</strong>
                        <form method="POST" action="{{ route('notifications.read-all') }}">
                            @csrf
                            <button class="link-btn" type="submit">{{ __('ui.topbar.mark_all_read') }}</button>
                        </form>
                    </div>
                    <div data-notif-list><p class="muted" style="padding:14px;margin:0">Loading...</p></div>
                    <a class="notif-foot" href="{{ route('notifications.index') }}">{{ __('ui.topbar.view_all_notifications') }}</a>
                </div>
            </div>

            <a class="user-chip" href="{{ route('account.edit') }}">
                <span class="avatar">{{ $me->initials() }}</span>
                <span><strong>{{ $me->name }}</strong><small>{{ $me->role }}</small></span>
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="btn btn-ghost btn-sm" type="submit"><x-icon name="logout"/> {{ __('ui.topbar.logout') }}</button>
            </form>
        </header>

        <main class="page">
            @include('partials.flash')
            @yield('content')
        </main>
    </div>
</div>
<div class="toast-wrap" data-toasts></div>
</body>
</html>
