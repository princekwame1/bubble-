@extends('layouts.shop')
@section('title', 'Order '.$order->code.' — BubblePop')

@section('robots', 'noindex, follow')

@section('content')
@php
    $steps = ['pending' => ['📝', 'Received'], 'confirmed' => ['✅', 'Confirmed'], 'out_for_delivery' => ['🛵', 'On the way'], 'delivered' => ['🎉', 'Delivered']];
    $keys = array_keys($steps);
    $at = array_search($order->status, $keys);
@endphp
<section class="page">
    <div class="wrap" style="max-width:820px">
        @if (session('placed'))
            <div class="flash flash-ok">🎉 Woohoo! Your order is in. Keep your code <b>{{ $order->code }}</b> to track it.@if ($order->payment_method === 'cod') We'll call {{ $order->phone }} to confirm.@endif</div>
        @endif
        @if (session('paid'))
            <div class="flash flash-ok">✅ Payment received! Your order is confirmed. We've sent a receipt by SMS.</div>
        @endif
        @if (session('referral_note'))
            <div class="flash flash-err">{{ session('referral_note') }}</div>
        @endif
        @if (session('pay_error'))
            <div class="flash flash-err">{{ session('pay_error') }}</div>
        @endif
        <h1>Order {{ $order->code }}</h1>
        @if ($order->needsOnlinePayment())
            <div class="pay-due">
                <div>
                    <b>Payment pending: {{ cedi($order->total) }}</b>
                    <span>Pay securely with MTN MoMo, Telecel Cash or AirtelTigo Money via Paystack. We start packing as soon as it's paid.</span>
                </div>
                <form method="POST" action="{{ route('payment.pay', $order) }}">@csrf<button class="btn-bubble">📱 Pay now with Mobile Money</button></form>
            </div>
        @endif
        <div class="panel">
            @if ($order->status === 'cancelled')
                <div class="flash flash-err">This order was cancelled.</div>
            @else
                <div class="timeline">
                    @foreach ($steps as $k => [$icon, $label])
                        @php $i = array_search($k, $keys); @endphp
                        <div class="tl {{ $at !== false && $i <= $at ? 'on' : '' }} {{ $i === $at ? 'now' : '' }}"><i>{{ $icon }}</i>{{ $label }}</div>
                    @endforeach
                </div>
            @endif
            <div class="two" style="gap:30px">
                <div>
                    @foreach ($order->items as $item)
                        <div class="sum-row"><span>{{ $item->quantity }} × {{ $item->name }}</span><span>{{ cedi($item->price * $item->quantity) }}</span></div>
                    @endforeach
                    <div class="sum-row"><span>Delivery ({{ $order->zone_name }})</span><span>{{ cedi($order->delivery_fee) }}</span></div>
                    @if ($order->discount > 0)<div class="sum-row"><span>Friend discount 🎁</span><span>− {{ cedi($order->discount) }}</span></div>@endif
                    <div class="sum-row total"><span>Total</span><span>{{ cedi($order->total) }}</span></div>
                </div>
                <div style="font-weight:700;color:var(--ink-soft)">
                    <p>👤 {{ $order->customer_name }}</p>
                    <p>📍 {{ $order->address }}{{ $order->landmark ? ' ('.$order->landmark.')' : '' }}</p>
                    <p>💳 {{ $order->payment_label }}
                        @if ($order->payment_status === 'paid')<span class="paid-badge">Paid</span>@elseif ($order->payment_method === 'momo')<span class="unpaid-badge">Not paid</span>@endif
                    </p>
                    <p>🕒 {{ $order->created_at->format('D j M, g:ia') }}</p>
                </div>
            </div>
        </div>
        @if ($myReferral)
            <div class="panel refer-cta">
                <div>
                    <h2 style="margin-bottom:4px">Share BubblePop, earn cash</h2>
                    <p class="refer-muted" style="margin:0">@if (\App\Support\Referrals::hasDiscount())Friends get {{ \App\Support\Referrals::describe('discount') }} off with your code <b>{{ $myReferral->code }}</b>.@else Your referral code is <b>{{ $myReferral->code }}</b>.@endif You earn {{ \App\Support\Referrals::describe('reward') }} for each friend's order, withdrawable to MoMo.</p>
                </div>
                <div style="display:flex;gap:8px;flex-wrap:wrap">
                    <a class="btn-bubble" target="_blank" rel="noopener" href="https://wa.me/?text={{ rawurlencode('Get '.\App\Support\Referrals::describe('discount').' off your first BubblePop bubble blaster with my link: '.$myReferral->link()) }}">Share on WhatsApp</a>
                    <a class="btn-bubble ghost" href="{{ route('refer') }}">My earnings</a>
                </div>
            </div>
        @endif
        <p style="text-align:center;margin-top:24px"><a class="btn-bubble ghost" href="{{ route('home') }}#shop">Back to the shop</a></p>
    </div>
</section>
@endsection
