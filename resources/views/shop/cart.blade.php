@extends('layouts.shop')
@section('title', 'Your cart — BubblePop')

@section('robots', 'noindex, follow')

@section('content')
<section class="page">
    <div class="wrap">
        <h1>Your cart 🛒</h1>
        @if ($lines->isEmpty())
            <div class="panel empty">
                <img src="{{ asset('img/bubble-gun.png') }}" alt="">
                <h2>Your cart has no bubbles yet</h2>
                <p style="margin:8px 0 20px;font-weight:600;color:var(--ink-soft)">Let's fix that.</p>
                <a class="btn-bubble" href="{{ route('home') }}#shop">Shop bubble guns</a>
            </div>
        @else
            <div class="two">
                <div class="panel">
                    @foreach ($lines as $l)
                        <div class="line">
                            <img src="{{ asset($l['product']->image) }}" alt="" style="background: {{ $l['product']->color }}">
                            <div><h3>{{ $l['product']->name }}</h3><span style="color:var(--ink-soft);font-weight:700">{{ cedi($l['product']->price) }} each</span></div>
                            <form method="POST" action="{{ route('cart.update', $l['product']) }}" class="qty">
                                @csrf @method('PATCH')
                                <button name="qty" value="{{ $l['qty'] - 1 }}" aria-label="Fewer">−</button>
                                <span>{{ $l['qty'] }}</span>
                                <button name="qty" value="{{ $l['qty'] + 1 }}" aria-label="More" @disabled($l['qty'] >= $l['product']->stock)>+</button>
                            </form>
                            <strong class="price" style="font-size:1.2rem">{{ cedi($l['line']) }}</strong>
                            <form method="POST" action="{{ route('cart.remove', $l['product']) }}">
                                @csrf @method('DELETE')
                                <button class="line-remove" aria-label="Remove {{ $l['product']->name }} from cart" title="Remove">✕</button>
                            </form>
                        </div>
                    @endforeach
                </div>
                <div class="panel">
                    <div class="sum-row"><span>Subtotal</span><span>{{ cedi($subtotal) }}</span></div>
                    <div class="sum-row"><span>Delivery</span><span>Next step</span></div>
                    <div class="sum-row total"><span>Total</span><span>{{ cedi($subtotal) }}+</span></div>
                    <a class="btn-bubble full big" href="{{ route('checkout') }}" style="margin-top:18px" data-blast>Checkout →</a>
                    <a href="{{ route('home') }}#shop" style="display:block;text-align:center;margin-top:14px;font-weight:700;color:var(--ink-soft)">Keep shopping</a>
                </div>
            </div>
        @endif
    </div>
</section>
@endsection
