@extends('layouts.shop')
@section('title', $product->name.' — Bubble Gun Price in Ghana | BubblePop')
@section('description', $product->name.' for '.cedi($product->price).' in Ghana. '.$product->tagline.' Same-day delivery in Accra. Pay with MoMo or cash on delivery.')
@section('og_type', 'product')
@section('og_image', asset($product->image))

@push('head')
<script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'Product',
    'name' => $product->name,
    'description' => $product->description ?: $product->tagline,
    'image' => [asset($product->image)],
    'sku' => $product->slug,
    'brand' => ['@type' => 'Brand', 'name' => 'BubblePop'],
    'category' => 'Bubble guns',
    'offers' => [
        '@type' => 'Offer',
        'url' => route('product', $product),
        'priceCurrency' => 'GHS',
        'price' => number_format((float) $product->price, 2, '.', ''),
        'availability' => $product->stock > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
        'itemCondition' => 'https://schema.org/NewCondition',
        'areaServed' => 'GH',
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) !!}
</script>
@endpush

@section('content')
<section class="page with-bubbles">
    @include('shop.partials.bubbles', ['count' => 28])
    <div class="wrap">
        <div class="pdp" style="--c: {{ $product->color }}">
            <div class="pimg"><img src="{{ asset($product->image) }}" alt="{{ $product->name }} bubble gun"></div>
            <div>
                @if ($product->badge)<span class="kicker">{{ $product->badge }}</span>@endif
                <h1>{{ $product->name }}</h1>
                <span class="price" style="font-size:2rem">{{ cedi($product->price) }}@if ($product->compare_price)<s>{{ cedi($product->compare_price) }}</s>@endif</span>
                <p class="desc">{{ $product->description }}</p>
                @if ($product->stock > 0)
                    <form method="POST" action="{{ route('cart.add', $product) }}" style="display:flex;gap:12px;flex-wrap:wrap;align-items:center">
                        @csrf
                        <div class="qty" data-qty>
                            <button type="button" data-step="-1">−</button><span>1</span><button type="button" data-step="1">+</button>
                            <input type="hidden" name="qty" value="1">
                        </div>
                        <button class="btn-bubble sun add-cta" data-blast><svg class="cart-ic" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M2 3h3l2.6 12.4a1.5 1.5 0 0 0 1.5 1.1h8.8a1.5 1.5 0 0 0 1.5-1.1L21 7H6"/></svg> Add to cart</button>
                        <button class="btn-bubble pink" name="buy_now" value="1" data-blast>Buy now</button>
                    </form>
                    <p style="margin-top:10px;font-weight:700;color:var(--ink-soft)">{{ $product->stock < 10 ? '🔥 Only '.$product->stock.' left!' : '✅ In stock' }}</p>
                @else
                    <p class="soldout">Sold out. Check back soon!</p>
                @endif
                <ul class="perks">
                    <li>🛵 Same-day delivery in central Accra</li>
                    <li>📱 Pay with Mobile Money or cash on delivery</li>
                    <li>🧴 Non-toxic, tear-free bubble solution</li>
                    <li>👨‍👩‍👧 Fun for ages 3 to 103</li>
                </ul>
            </div>
        </div>
    </div>
</section>

@if ($more->isNotEmpty())
<section class="sec">
    <div class="wrap">
        <div class="sec-head"><h2>More bubble fun</h2></div>
        <div class="grid">@foreach ($more as $p) @include('shop.partials.card', ['p' => $p]) @endforeach</div>
    </div>
</section>
@endif
@endsection

@push('scripts')
<script>
document.querySelectorAll('[data-qty]').forEach(function (q) {
    var span = q.querySelector('span'), input = q.querySelector('input');
    q.addEventListener('click', function (e) {
        var b = e.target.closest('[data-step]'); if (!b) return;
        var v = Math.max(1, Math.min({{ min(20, $product->stock) }}, parseInt(input.value, 10) + parseInt(b.dataset.step, 10)));
        input.value = v; span.textContent = v;
    });
});
</script>
@endpush
