@extends('layouts.admin')
@section('title', 'Orders')

@section('content')
<div class="page-head">
    <h1 class="section-title">Orders</h1>
</div>

<div class="bb-filters">
    <a class="bb-pill {{ request('status') ? '' : 'on' }}" href="{{ route('dashboard.orders') }}">All <small>{{ $counts->sum() }}</small></a>
    @foreach (\App\Models\Order::STATUSES as $k => $label)
        <a class="bb-pill {{ request('status') === $k ? 'on' : '' }}" href="{{ route('dashboard.orders', ['status' => $k]) }}">{{ $label }} <small>{{ $counts[$k] ?? 0 }}</small></a>
    @endforeach
    <form class="bb-search" method="GET">
        @if (request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search code, name or phone">
    </form>
</div>

<div class="card bb-table-wrap">
    <table class="bb-table">
        <thead><tr><th>Order</th><th>Customer</th><th>Delivery zone</th><th>Payment</th><th>Total</th><th>Status</th><th>Placed</th></tr></thead>
        <tbody>
            @forelse ($orders as $o)
                <tr>
                    <td><a href="{{ route('dashboard.orders.show', $o) }}">{{ $o->code }}</a></td>
                    <td>{{ $o->customer_name }}<div class="muted">{{ $o->phone }}</div></td>
                    <td>{{ $o->zone_name }}</td>
                    <td>{{ $o->payment_label }}<br><small style="font-weight:700;color:{{ $o->payment_status === 'paid' ? '#16a34a' : '#9aa5bb' }}">{{ $o->payment_status === 'paid' ? 'Paid' : 'Unpaid' }}</small></td>
                    <td class="num-cell">{{ cedi($o->total) }}</td>
                    <td><span class="st st-{{ $o->status }}">{{ $o->status_label }}</span></td>
                    <td class="muted">{{ $o->created_at->diffForHumans() }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="muted" style="text-align:center;padding:40px">No orders found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
{{ $orders->links() }}
@endsection
