@extends('layouts.shop')

@push('head')
@php
    $schema = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'Store',
                '@id' => url('/').'#store',
                'name' => 'BubblePop',
                'url' => url('/'),
                'logo' => asset('img/logo.png'),
                'image' => asset('img/hero.jpg'),
                'description' => 'Bubble guns, bubble machines and bubble solution in Ghana, delivered across Accra.',
                'currenciesAccepted' => 'GHS',
                'paymentAccepted' => 'Mobile Money, Cash',
                'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Accra', 'addressCountry' => 'GH'],
                'areaServed' => ['@type' => 'City', 'name' => 'Accra'],
            ],
            [
                '@type' => 'ItemList',
                'name' => 'Bubble guns',
                'itemListElement' => $products->values()->map(fn ($p, $i) => [
                    '@type' => 'ListItem',
                    'position' => $i + 1,
                    'item' => [
                        '@type' => 'Product',
                        'name' => $p->name,
                        'description' => $p->tagline,
                        'image' => asset($p->image),
                        'url' => route('product', $p),
                        'brand' => ['@type' => 'Brand', 'name' => 'BubblePop'],
                        'offers' => [
                            '@type' => 'Offer',
                            'priceCurrency' => 'GHS',
                            'price' => number_format((float) $p->price, 2, '.', ''),
                            'availability' => $p->stock > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
                        ],
                    ],
                ])->all(),
            ]
        ],
    ];
@endphp
<script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('content')
@php $heroPhoto = file_exists(public_path('img/hero.jpg')); @endphp
<section class="hero {{ $heroPhoto ? 'photo' : '' }}" @if ($heroPhoto) style="--hero-img: url('{{ asset('img/hero.jpg') }}'); --hero-img-mobile: url('{{ asset(file_exists(public_path('img/hero-mobile.jpg')) ? 'img/hero-mobile.jpg' : 'img/hero.jpg') }}')" @endif>
    @include('shop.partials.bubbles', ['count' => 45])
    <div class="wrap">
        <div class="hero-panel">
            <div class="hero-copy">
                <h1 class="burst-title"><img src="{{ asset('img/let-the-fun-burst-banner.png') }}" alt="Bubble guns in Ghana: Let the Fun Burst! More bubbles. More giggles. More unforgettable moments." width="900" height="540"></h1>
                <div class="hero-ctas"><a class="btn-bubble big" href="#shop">Shop the Fun →</a></div>
            </div>
            @unless ($heroPhoto)
                <div class="hero-art"><img src="{{ asset('img/bubble-gun.png') }}" alt="Blue and yellow bubble gun shooting rainbow bubbles"></div>
            @endunless
            <div class="sticker">Turn ordinary days into bubble adventures! 💖</div>
        </div>
    </div>
</section>

<section class="sec" id="shop">
    <div class="wrap">
        <div class="shop-head">
            <span class="kicker">The blasters</span>
            <h2>Our Bubble Blasters</h2>
            <p>Automatic bubble guns, bubble machines and bubble solution, with prices in Ghana cedis.</p>
        </div>
        <div class="shelf">
            @if (request('q'))
                <p class="search-note">Results for “{{ request('q') }}” · <a href="{{ route('home') }}#shop">Show all</a></p>
            @endif
            @if ($products->isEmpty())
                <p class="empty-note">No bubble guns match “{{ request('q') }}”. Try another word.</p>
            @else
                <div class="grid">
                    @foreach ($products as $p)
                        @include('shop.partials.card', ['p' => $p])
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</section>

@if (\App\Support\Referrals::enabled())
<section class="sec" id="refer">
    <div class="wrap">
        <div class="refer-ad">
            <div>
                <span class="kicker">Refer &amp; Earn</span>
                <h2>Share the bubbles, earn real cash</h2>
                <p>@if (\App\Support\Referrals::hasDiscount())Friends get <b>{{ \App\Support\Referrals::describe('discount') }} off</b> their first order. @endif Share your link and earn <b>{{ \App\Support\Referrals::describe('reward') }}</b> when their order is delivered, paid straight to your Mobile Money.</p>
                <a class="btn-bubble pink" href="{{ route('refer') }}">Get my referral link</a>
            </div>
            <div class="refer-ad-steps">
                <span>🔗 Share your link</span>
                <span>🛒 Friend orders</span>
                <span>📱 Cash to MoMo</span>
            </div>
        </div>
    </div>
</section>
@endif

<section class="sec" id="delivery">
    <div class="wrap">
        <div class="dlv">
            <div class="dlv-zones">
                <div class="dlv-head">
                    <div>
                        <span class="kicker">🛵 Accra delivery</span>
                        <h2>Delivery areas &amp; fees</h2>
                        <p>Same day in central Accra for orders before 2pm. Pay with MoMo or cash on delivery.</p>
                    </div>
                <label class="dlv-search">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
                    <input type="search" placeholder="Find your area, e.g. Madina" aria-label="Find your delivery area" data-zone-search>
                </label>
                </div>
                @foreach ($zones->groupBy('eta') as $eta => $group)
                    <div class="dlv-group" data-zone-group>
                        <h3><span class="dot {{ \Illuminate\Support\Str::slug($eta) }}"></span>{{ $eta }} delivery</h3>
                        <ul>
                            @foreach ($group as $z)
                                <li data-zone="{{ strtolower($z->name) }}"><span class="name">{{ $z->name }}</span><span class="fee">{{ cedi($z->fee) }}</span></li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
                <p class="dlv-none" hidden data-zone-none>Not listed? Pick the closest area at checkout and we'll sort it out.</p>
            </div>
        </div>
    </div>
</section>

@push('scripts')
<script>
(function () {
    var input = document.querySelector('[data-zone-search]');
    if (!input) return;
    input.addEventListener('input', function () {
        var q = input.value.trim().toLowerCase(), any = false;
        document.querySelectorAll('[data-zone-group]').forEach(function (g) {
            var shown = 0;
            g.querySelectorAll('[data-zone]').forEach(function (li) {
                var hit = !q || li.dataset.zone.indexOf(q) !== -1;
                li.hidden = !hit; if (hit) shown++;
            });
            g.hidden = !shown; if (shown) any = true;
        });
        document.querySelector('[data-zone-none]').hidden = any;
    });
})();
</script>
@endpush
@endsection
