@extends('layouts.admin')
@section('title', 'Dashboard')

@section('content')
<div class="dash-hero">
    <div class="dash-hero-text">
        <span class="dash-eyebrow">{{ now()->format('l, F j, Y') }}</span>
        <h1 class="section-title">Welcome back, {{ explode(' ', auth()->user()->name)[0] }} 🫧</h1>
        <p class="dash-hero-sub">Here's how bubble sales are going across Accra today.</p>
    </div>
    <img class="bb-hero-gun" src="{{ asset('img/bubble-gun.png') }}" alt="">
    <a class="btn btn-primary dash-hero-cta" href="{{ route('dashboard.orders', ['status' => 'pending']) }}">Pending orders ({{ $counts['pending'] }})</a>
</div>

<div class="stat-cards">
    <div class="stat-card">
        <span class="stat-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg></span>
        <div class="num">GH₵ {{ number_format($counts['revenue']) }}</div>
        <div class="lbl">Revenue (excl. cancelled)</div>
    </div>
    <div class="stat-card">
        <span class="stat-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg></span>
        <div class="num">{{ number_format($counts['orders']) }}</div>
        <div class="lbl">Total orders</div>
        <div class="stat-meta">{{ $counts['today'] }} today</div>
    </div>
    <div class="stat-card">
        <span class="stat-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg></span>
        <div class="num">{{ number_format($counts['pending']) }}</div>
        <div class="lbl">To deliver</div>
    </div>
    <div class="stat-card">
        <span class="stat-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg></span>
        <div class="num">{{ $counts['low_stock'] }}</div>
        <div class="lbl">Low-stock products</div>
        <div class="stat-meta">fewer than 10 left</div>
    </div>
</div>

<div class="dash-cols">
    <div class="dash-main">
        <div class="dash-block-head"><h2>Sales, last 7 days</h2></div>
        @php $max = max(1, $days->max('total')); @endphp
        <div class="card">
            <div class="bb-bars">
                @foreach ($days as $d)
                    <div class="bb-bar" title="{{ cedi($d['total']) }}">
                        <b>{{ $d['total'] ? number_format($d['total']) : '' }}</b>
                        <i class="{{ $d['total'] ? '' : 'zero' }}" style="height: {{ max(2, $d['total'] / $max * 100) }}%"></i>
                        <span>{{ $d['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="dash-block-head" style="margin-top:22px"><h2>Recent orders</h2><a href="{{ route('dashboard.orders') }}">View all</a></div>
        <div class="card dash-recent">
            @forelse ($recent as $o)
                <a class="recent-row" href="{{ route('dashboard.orders.show', $o) }}">
                    <span class="recent-avatar">{{ strtoupper(mb_substr($o->customer_name, 0, 1)) }}</span>
                    <span class="recent-info">
                        <span class="recent-name">{{ $o->customer_name }} · {{ cedi($o->total) }}</span>
                        <span class="recent-sub">{{ $o->code }} · {{ $o->zone_name }}</span>
                    </span>
                    <span class="st st-{{ $o->status }}">{{ $o->status_label }}</span>
                </a>
            @empty
                <p class="dash-empty">No orders yet.</p>
            @endforelse
        </div>
    </div>

    <div class="dash-side">
        <div class="dash-block-head"><h2>Top sellers</h2></div>
        <div class="card">
            <ul class="bb-list">
                @forelse ($top as $t)
                    <li><span>{{ $t->name }}</span><span class="muted">{{ $t->qty }} sold · {{ cedi($t->revenue) }}</span></li>
                @empty
                    <li class="muted">Nothing sold yet.</li>
                @endforelse
            </ul>
        </div>

        <div class="dash-block-head" style="margin-top:22px"><h2>Busiest Accra zones</h2><a href="{{ route('dashboard.zones') }}">Zones</a></div>
        <div class="card">
            <ul class="bb-list">
                @forelse ($zones as $z)
                    <li><span>📍 {{ $z->zone_name }}</span><span class="muted">{{ $z->c }} orders</span></li>
                @empty
                    <li class="muted">No deliveries yet.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection
