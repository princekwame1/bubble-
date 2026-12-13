@extends('layouts.admin')
@section('title', 'Order '.$order->code)

@section('content')
<div class="page-head">
    <div>
        <a class="muted" href="{{ route('dashboard.orders') }}" style="text-decoration:none">← All orders</a>
        <h1 class="section-title">Order {{ $order->code }}</h1>
    </div>
    <span class="st st-{{ $order->status }}" style="font-size:14px">{{ $order->status_label }}</span>
</div>

<div class="order-grid">
    <div class="card bb-table-wrap">
        <table class="bb-table">
            <thead><tr><th>Item</th><th>Price</th><th>Qty</th><th style="text-align:right">Line total</th></tr></thead>
            <tbody>
                @foreach ($order->items as $i)
                    <tr><td>{{ $i->name }}</td><td class="num-cell">{{ cedi($i->price) }}</td><td>× {{ $i->quantity }}</td><td class="num-cell" style="text-align:right">{{ cedi($i->price * $i->quantity) }}</td></tr>
                @endforeach
            </tbody>
            <tbody class="totals">
                <tr><td colspan="3" style="text-align:right" class="muted">Subtotal</td><td class="num-cell" style="text-align:right">{{ cedi($order->subtotal) }}</td></tr>
                <tr><td colspan="3" style="text-align:right" class="muted">Delivery ({{ $order->zone_name }})</td><td class="num-cell" style="text-align:right">{{ cedi($order->delivery_fee) }}</td></tr>
                @if ($order->discount > 0)<tr><td colspan="3" style="text-align:right" class="muted">Referral discount</td><td class="num-cell" style="text-align:right">− {{ cedi($order->discount) }}</td></tr>@endif
                @if ($order->referrer)<tr><td colspan="4" style="text-align:right" class="muted">Referred by {{ $order->referrer->name }} ({{ $order->referrer->code }}) · reward {{ cedi($order->referral_reward) }} · {{ $order->referral_status }}</td></tr>@endif
                <tr class="grand"><td colspan="3" style="text-align:right">Total</td><td class="num-cell" style="text-align:right">{{ cedi($order->total) }}</td></tr>
            </tbody>
        </table>
    </div>

    <div style="display:grid;gap:16px">
        <div class="card card-pad">
            <h3 style="margin-bottom:14px;font-weight:500">Update status</h3>
            <form class="inline-form" method="POST" action="{{ route('dashboard.orders.status', $order) }}">
                @csrf @method('PATCH')
                <select name="status" style="flex:1">
                    @foreach (\App\Models\Order::STATUSES as $k => $label)
                        <option value="{{ $k }}" @selected($order->status === $k)>{{ $label }}</option>
                    @endforeach
                </select>
                <button class="btn btn-primary">Save</button>
            </form>
        </div>
        <div class="card card-pad">
            <h3 style="margin-bottom:14px;font-weight:500">Customer & delivery</h3>
            <dl class="kv">
                <dt>Name</dt><dd>{{ $order->customer_name }}</dd>
                <dt>Phone</dt><dd><a href="tel:{{ $order->phone }}">{{ $order->phone }}</a> · <a href="https://wa.me/{{ preg_replace('/^0/', '233', $order->phone) }}" target="_blank">WhatsApp</a></dd>
                @if ($order->email)<dt>Email</dt><dd>{{ $order->email }}</dd>@endif
                <dt>Zone</dt><dd>{{ $order->zone_name }}</dd>
                <dt>Address</dt><dd>{{ $order->address }}</dd>
                @if ($order->landmark)<dt>Landmark</dt><dd>{{ $order->landmark }}</dd>@endif
                <dt>Payment</dt><dd>{{ $order->payment_label }} · <b style="color:{{ $order->payment_status === 'paid' ? '#16a34a' : '#dc2626' }}">{{ $order->payment_status === 'paid' ? 'Paid'.($order->paid_at ? ' '.$order->paid_at->format('j M, g:ia') : '') : 'Unpaid' }}</b>@if ($order->payment_reference)<br><small>Paystack ref: {{ $order->payment_reference }}</small>@endif</dd>
                @if ($order->note)<dt>Note</dt><dd>{{ $order->note }}</dd>@endif
                <dt>Placed</dt><dd>{{ $order->created_at->format('D j M Y, g:ia') }}</dd>
            </dl>
        </div>
        <div class="card card-pad">
            <h3 style="margin-bottom:14px;font-weight:500">SMS messages</h3>
            @if ($order->smsMessages->isEmpty())
                <p class="muted">No texts sent for this order yet.</p>
            @else
                <ul class="sms-list">
                    @foreach ($order->smsMessages as $sms)
                        @include('admin.partials.sms-item', ['sms' => $sms])
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</div>
@endsection
