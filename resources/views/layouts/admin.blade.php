<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard') — BubblePop</title>
    <script>if (localStorage.getItem('sidebarCollapsed') === 'true') document.documentElement.classList.add('is-collapsed');</script>
    <script>document.documentElement.dataset.theme = localStorage.getItem('admin.theme') === 'light' ? 'light' : 'dark';</script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;600;700&family=Fredoka:wght@600;700&display=swap">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/admin-shop.css') }}?v={{ filemtime(public_path('css/admin-shop.css')) }}">
    <link rel="icon" href="{{ asset('img/bubble-gun.png') }}">
</head>
<body class="admin-body">
    @php
        $ico = [
            'dash' => '<rect x="3" y="3" width="7" height="9"/><rect x="14" y="3" width="7" height="5"/><rect x="14" y="12" width="7" height="9"/><rect x="3" y="16" width="7" height="5"/>',
            'orders' => '<path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/>',
            'products' => '<path d="M21 8H3l1.5-4.5A2 2 0 0 1 6.4 2h11.2a2 2 0 0 1 1.9 1.5z"/><rect x="3" y="8" width="18" height="13" rx="2"/><line x1="10" y1="13" x2="14" y2="13"/>',
            'zones' => '<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>',
            'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
            'gift' => '<polyline points="20 12 20 22 4 22 4 12"/><rect x="2" y="7" width="20" height="5"/><line x1="12" y1="22" x2="12" y2="7"/><path d="M12 7H7.5a2.5 2.5 0 0 1 0-5C11 2 12 7 12 7z"/><path d="M12 7h4.5a2.5 2.5 0 0 0 0-5C13 2 12 7 12 7z"/>',
            'sms' => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
            'globe' => '<circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>',
        ];
        $svg = fn ($k) => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">'.$ico[$k].'</svg>';
        $caret = '<svg class="side-caret" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>';
    @endphp
    <aside class="admin-sidebar">
        <a class="side-logo bb-side-logo" href="{{ route('dashboard') }}">
            <img class="bb-mark" src="{{ asset('img/bubble-gun.png') }}" alt="">
            <span class="side-logo-full"><img src="{{ asset('img/logo.png') }}" alt="BubblePop" class="bb-wordmark"></span>
        </a>

        <nav class="side-nav">
            <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">{!! $svg('dash') !!} Dashboard</a>

            <div class="side-group open" data-side-group>
                <button type="button" class="side-group-toggle" data-side-toggle><span>Store</span>{!! $caret !!}</button>
                <div class="side-group-items">
                    <a href="{{ route('dashboard.orders') }}" class="{{ request()->routeIs('dashboard.orders*') ? 'active' : '' }}">{!! $svg('orders') !!} Orders</a>
                    <a href="{{ route('dashboard.products') }}" class="{{ request()->routeIs('dashboard.products*') ? 'active' : '' }}">{!! $svg('products') !!} Products</a>
                    <a href="{{ route('dashboard.zones') }}" class="{{ request()->routeIs('dashboard.zones*') ? 'active' : '' }}">{!! $svg('zones') !!} Accra Delivery Zones</a>
                    <a href="{{ route('dashboard.referrals') }}" class="{{ request()->routeIs('dashboard.referrals*') ? 'active' : '' }}">{!! $svg('gift') !!} Refer &amp; Earn</a>
                    <a href="{{ route('dashboard.sms') }}" class="{{ request()->routeIs('dashboard.sms*') ? 'active' : '' }}">{!! $svg('sms') !!} SMS Log</a>
                </div>
            </div>

            <div class="side-group open" data-side-group>
                <button type="button" class="side-group-toggle" data-side-toggle><span>General</span>{!! $caret !!}</button>
                <div class="side-group-items">
                    <a href="{{ route('dashboard.settings') }}" class="{{ request()->routeIs('dashboard.settings*') ? 'active' : '' }}">{!! $svg('settings') !!} Payment Settings</a>
                    <a href="{{ route('home') }}" target="_blank">{!! $svg('globe') !!} View Shop</a>
                </div>
            </div>
        </nav>
    </aside>

    <div class="sidebar-backdrop" data-sidebar-close></div>

    <main class="admin-content">
        <header class="admin-topbar">
            <button id="sidebarToggle" class="sidebar-toggle" title="Toggle sidebar">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
            </button>
            <div class="topbar-right">
                <button type="button" class="icon-btn theme-toggle" data-theme-toggle title="Switch light / dark mode" aria-label="Switch light or dark mode">
                    <svg class="icon-sun" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>
                    <svg class="icon-moon" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                </button>
                <a class="icon-btn" href="{{ route('home') }}" target="_blank" rel="noopener" title="View shop" aria-label="View shop">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                </a>
                <details class="profile-menu" id="profileMenu">
                    <summary>
                        <span class="side-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                        <span class="pm-name"><strong>{{ auth()->user()->name }}</strong><small>Store admin</small></span>
                        <span class="pm-caret">▾</span>
                    </summary>
                    <div class="pm-dropdown">
                        <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Log Out</button></form>
                    </div>
                </details>
            </div>
        </header>

        <div class="admin-page">
            @if (session('status'))<div class="success-box">{{ session('status') }}</div>@endif
            @if ($errors->any())<div class="error-box">{{ $errors->first() }}</div>@endif
            @yield('content')
        </div>
    </main>

    <script>
        document.addEventListener('click', function (e) {
            var menu = document.getElementById('profileMenu');
            if (menu && menu.open && !menu.contains(e.target)) menu.open = false;
            var toggle = e.target.closest('[data-side-toggle]');
            if (toggle) toggle.closest('[data-side-group]').classList.toggle('open');
        });
        document.querySelector('[data-theme-toggle]').addEventListener('click', function () {
            var theme = document.documentElement.dataset.theme === 'light' ? 'dark' : 'light';
            document.documentElement.dataset.theme = theme;
            localStorage.setItem('admin.theme', theme);
        });
        var mobileNav = window.matchMedia('(max-width: 860px)');
        document.getElementById('sidebarToggle').addEventListener('click', function () {
            if (mobileNav.matches) {
                document.documentElement.classList.toggle('nav-open');
            } else {
                localStorage.setItem('sidebarCollapsed', document.documentElement.classList.toggle('is-collapsed'));
            }
        });
        document.querySelector('[data-sidebar-close]').addEventListener('click', function () {
            document.documentElement.classList.remove('nav-open');
        });
        mobileNav.addEventListener('change', function () {
            document.documentElement.classList.remove('nav-open');
        });
        document.addEventListener('submit', function (e) {
            var form = e.target.closest('form[data-confirm]');
            if (form && !confirm(form.dataset.confirm)) e.preventDefault();
        });
    </script>
</body>
</html>
