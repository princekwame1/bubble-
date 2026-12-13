<article class="pcard" style="--c: {{ $p->color }}">
    @if ($p->badge)<span class="badge">{{ $p->badge }}</span>@endif
    <a class="pimg" href="{{ route('product', $p) }}"><img src="{{ asset($p->image) }}" alt="{{ $p->name }} – bubble gun in Ghana" loading="lazy"></a>
    <div class="pbody">
        <h3><a href="{{ route('product', $p) }}">{{ $p->name }}</a></h3>
        <p class="tag">{{ $p->tagline }}</p>
        <span class="price">{{ cedi($p->price) }}@if ($p->compare_price)<s>{{ number_format($p->compare_price) }}</s>@endif</span>
        @if ($p->stock > 0)
            <form method="POST" action="{{ route('cart.add', $p) }}">@csrf<button class="add-btn" data-blast aria-label="Add {{ $p->name }} to cart"><svg class="cart-ic" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M2 3h3l2.6 12.4a1.5 1.5 0 0 0 1.5 1.1h8.8a1.5 1.5 0 0 0 1.5-1.1L21 7H6"/></svg> Add to Cart</button></form>
        @else
            <span class="soldout">Sold out</span>
        @endif
    </div>
</article>
