<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @php
        $seoTitle = trim($__env->yieldContent('title')) ?: 'Bubble Guns in Ghana | Automatic & Electric Bubble Guns — BubblePop';
        $seoDesc = trim($__env->yieldContent('description')) ?: 'Buy bubble guns in Ghana at great prices: automatic and electric bubble guns, bubble machines, bubble guns with lights and bubble solution. Same-day delivery in Accra. Pay with MoMo or cash on delivery.';
        $seoImage = trim($__env->yieldContent('og_image')) ?: asset('img/hero.jpg');
        $canonical = trim($__env->yieldContent('canonical')) ?: url()->current();
    @endphp
    <title>{{ $seoTitle }}</title>
    <meta name="description" content="{{ $seoDesc }}">
    <meta name="keywords" content="bubble gun, bubble gun price in Ghana, automatic bubble gun, electric bubble gun, bubble machine, bubble machine gun, 32 holes bubble gun, bazooka bubble gun, gatling bubble gun, bubble blower, bubble gun with light, bubble solution, bubble liquid, bubble machine for party, bubble machine for wedding, Accra">
    <meta name="robots" content="@yield('robots', 'index, follow')">
    <link rel="canonical" href="{{ $canonical }}">
    <meta name="theme-color" content="#16205b">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:site_name" content="BubblePop">
    <meta property="og:locale" content="en_GH">
    <meta property="og:title" content="{{ $seoTitle }}">
    <meta property="og:description" content="{{ $seoDesc }}">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:image" content="{{ $seoImage }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $seoTitle }}">
    <meta name="twitter:description" content="{{ $seoDesc }}">
    <meta name="twitter:image" content="{{ $seoImage }}">
    @stack('head')
    <link rel="icon" href="{{ asset('img/bubble-gun.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('img/bubble-gun.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&family=Nunito:wght@500;600;700;800&display=swap">
    <link rel="stylesheet" href="{{ asset('css/shop.css') }}?v={{ filemtime(public_path('css/shop.css')) }}">
</head>
<body class="{{ request()->routeIs('home') ? 'over-hero' : '' }}">
    <div class="bubble-layer" aria-hidden="true"></div>

    @php($me = \App\Support\Referrals::enabled() ? \App\Models\Referrer::current() : null)
    <header class="topnav{{ $me ? ' has-acct' : '' }}">
        <div class="wrap">
            <a class="logo" href="{{ route('home') }}"><img src="{{ asset('img/logo.png') }}" alt="BubblePop"></a>
            <nav class="navlinks" id="siteNav">
                <a class="{{ request()->routeIs('home') ? 'on' : '' }}" href="{{ route('home') }}">Home</a>
                <a href="{{ route('home') }}#shop">Shop</a>
                <a href="{{ route('home') }}#delivery">Delivery</a>
                <a class="{{ request()->routeIs('track*') ? 'on' : '' }}" href="{{ route('track.form') }}">Track order</a>
                @if (\App\Support\Referrals::enabled())<a class="{{ request()->routeIs('refer', 'earn') ? 'on' : '' }}" href="{{ route($me ? 'earn' : 'refer') }}">{{ $me ? 'My earnings' : 'Refer & Earn' }}</a>@endif
            </nav>
            <form class="search" method="GET" action="{{ route('home') }}#shop" role="search">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Search bubble guns…" aria-label="Search bubble guns">
                <button type="submit" aria-label="Search"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg></button>
            </form>
            <a class="cart-btn" href="{{ route('cart') }}"><svg class="cart-ic" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M2 3h3l2.6 12.4a1.5 1.5 0 0 0 1.5 1.1h8.8a1.5 1.5 0 0 0 1.5-1.1L21 7H6"/></svg> Cart (<span class="count" data-cart-count>{{ \App\Support\Cart::count() }}</span>)</a>
            @if ($me)
                <details class="acct" data-acct>
                    <summary aria-label="My account"><span class="acct-avatar" aria-hidden="true">{{ $me->initial() }}</span><span class="acct-name">{{ $me->firstName() }}</span></summary>
                    <div class="acct-menu">
                        <div class="acct-who"><b>{{ $me->name }}</b><small>{{ $me->phone }}</small><small>Code: {{ $me->code }}</small></div>
                        <a href="{{ route('earn') }}">My earnings</a>
                        <a href="{{ route('earn') }}#profile">My profile</a>
                        <form method="POST" action="{{ route('earn.logout') }}">@csrf<button>Sign out</button></form>
                    </div>
                </details>
            @endif
            <button type="button" class="nav-toggle" data-nav-toggle aria-label="Open menu" aria-expanded="false" aria-controls="siteNav"><span></span><span></span><span></span></button>
        </div>
    </header>

    @if (session('popped'))<div class="toast">{{ session('popped') }}</div>@endif

    @yield('content')

    <footer class="site-footer">
        <svg class="wave" viewBox="0 0 1440 90" preserveAspectRatio="none" aria-hidden="true"><path d="M0 50 C 180 0 360 0 540 40 S 900 90 1080 50 S 1350 0 1440 30 V90 H0z"/></svg>
        <div class="f-bubbles" aria-hidden="true">@for ($i = 0; $i < 6; $i++)<span style="left: {{ 8 + $i * 16 }}%; width: {{ 16 + ($i * 13) % 30 }}px; height: {{ 16 + ($i * 13) % 30 }}px; animation-duration: {{ 12 + ($i * 5) % 7 }}s; animation-delay: -{{ ($i * 4) % 12 }}s"></span>@endfor</div>
        <div class="wrap">
            <div class="f-grid">
                <div class="f-brand">
                    <a class="f-logo" href="{{ route('home') }}"><img src="{{ asset('img/logo.png') }}" alt="BubblePop"></a>
                    <p>Big bubbles. Bigger smiles.<br>Bubble guns delivered all over Accra.</p>
                </div>
                <nav class="f-links" aria-label="Footer">
                    <a href="{{ route('home') }}#shop">Shop</a>
                    <a href="{{ route('home') }}#delivery">Delivery areas</a>
                    <a href="{{ route('track.form') }}">Track an order</a>
                    @if (\App\Support\Referrals::enabled())<a href="{{ route('refer') }}">Refer &amp; Earn</a>@endif
                    <a href="{{ route('cart') }}">Your cart</a>
                </nav>
            </div>
            <div class="fine"><span>© {{ date('Y') }} BubblePop · Accra, Ghana</span></div>
        </div>
    </footer>

    <script>
        (function () {
            if (!document.body.classList.contains('over-hero')) return;
            var nav = document.querySelector('.topnav');
            function check() { nav.classList.toggle('solid', window.scrollY > 40); }
            check(); window.addEventListener('scroll', check, { passive: true });
        })();
    </script>
    <script>
        (function () {
            var nav = document.querySelector('.topnav');
            var btn = nav.querySelector('[data-nav-toggle]');
            function setOpen(open) {
                nav.classList.toggle('open', open);
                btn.setAttribute('aria-expanded', open ? 'true' : 'false');
                btn.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
            }
            btn.addEventListener('click', function () { setOpen(!nav.classList.contains('open')); });
            nav.addEventListener('click', function (e) { if (e.target.closest('.navlinks a')) setOpen(false); });
            document.addEventListener('click', function (e) { if (!nav.contains(e.target)) setOpen(false); });
            document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setOpen(false); });
        })();
        (function () {
            var acct = document.querySelector('[data-acct]');
            if (!acct) return;
            document.addEventListener('click', function (e) { if (!acct.contains(e.target)) acct.open = false; });
            document.addEventListener('keydown', function (e) { if (e.key === 'Escape') acct.open = false; });
            acct.querySelectorAll('a').forEach(function (a) { a.addEventListener('click', function () { acct.open = false; }); });
        })();
    </script>
    <script src="{{ asset('js/bubbles.js') }}?v={{ filemtime(public_path('js/bubbles.js')) }}"></script>
    @stack('scripts')
</body>
</html>
