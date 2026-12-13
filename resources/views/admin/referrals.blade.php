@extends('layouts.admin')
@section('title', 'Refer & Earn')

@section('content')
<div class="page-head">
    <h1 class="section-title">Refer &amp; Earn</h1>
</div>

<div class="stat-cards" style="margin-bottom:16px">
    <div class="stat-card"><div class="num">{{ cedi($totals['pending']) }}</div><div class="lbl">Withdrawals to pay</div></div>
    <div class="stat-card"><div class="num">{{ cedi($totals['paid']) }}</div><div class="lbl">Paid out to MoMo</div></div>
    <div class="stat-card"><div class="num">{{ number_format($totals['orders']) }}</div><div class="lbl">Referred orders</div></div>
</div>

<form class="card card-pad" method="POST" action="{{ route('dashboard.referrals.settings') }}" style="margin-bottom:16px">
    @csrf @method('PUT')
    <h2 style="font-size:17px;margin:0 0 6px">Programme settings</h2>
    <p class="muted" style="margin:0 0 18px">Percentages are taken from the order subtotal (delivery not included). Rewards are earned when the friend's order is marked <strong>Delivered</strong>, and cancelled if the order is cancelled.</p>
    <div class="bb-form">
        <div class="full"><label><input type="checkbox" name="enabled" value="1" @checked(old('enabled', $settings['enabled']))> Refer &amp; Earn is switched on (shown on the website)</label></div>
        <div>
            <label>Referrer earns</label>
            <select name="reward_type">@foreach ($types as $k => $label)<option value="{{ $k }}" @selected(old('reward_type', $settings['reward']['type']) === $k)>{{ $label }}</option>@endforeach</select>
        </div>
        <div>
            <label>Reward value (% or GH₵)</label>
            <input type="number" step="0.01" min="0" name="reward_value" value="{{ old('reward_value', $settings['reward']['value']) }}" required>
        </div>
        <div>
            <label>Friend's first-order discount</label>
            <select name="discount_type">@foreach ($types as $k => $label)<option value="{{ $k }}" @selected(old('discount_type', $settings['discount']['type']) === $k)>{{ $label }}</option>@endforeach</select>
        </div>
        <div>
            <label>Discount value (% or GH₵, 0 for none)</label>
            <input type="number" step="0.01" min="0" name="discount_value" value="{{ old('discount_value', $settings['discount']['value']) }}" required>
        </div>
        <div>
            <label>Minimum withdrawal (GH₵)</label>
            <input type="number" step="0.01" min="1" name="min_withdrawal" value="{{ old('min_withdrawal', $settings['min_withdrawal']) }}" required>
        </div>
    </div>
    <div style="margin-top:18px"><button class="btn btn-primary">Save settings</button></div>
</form>

<div class="card bb-table-wrap" style="margin-bottom:16px">
    <div class="card-pad" style="padding-bottom:0"><h2 style="font-size:17px;margin:0">MoMo withdrawal requests</h2>
        <p class="muted" style="margin:6px 0 0">Send the money from your MoMo wallet, then mark it paid. The customer gets an SMS either way.</p></div>
    <table class="bb-table">
        <thead><tr><th>Requested</th><th>Referrer</th><th>Amount</th><th>Send to</th><th>Status</th><th></th></tr></thead>
        <tbody>
            @forelse ($withdrawals as $w)
                <tr>
                    <td>{{ $w->created_at->format('j M, g:ia') }}</td>
                    <td>{{ $w->referrer->name }}<br><small class="muted">{{ $w->referrer->phone }} · {{ $w->referrer->code }}</small></td>
                    <td class="num-cell"><strong>{{ cedi($w->amount) }}</strong></td>
                    <td>{{ $w->network_label }}<br><small class="muted">{{ $w->momo_number }} · {{ $w->momo_name }}</small></td>
                    <td><span class="st st-{{ ['pending' => 'pending', 'paid' => 'delivered', 'rejected' => 'cancelled'][$w->status] }}">{{ \App\Models\ReferralWithdrawal::STATUSES[$w->status] }}</span>
                        @if ($w->admin_note)<br><small class="muted">{{ $w->admin_note }}</small>@endif</td>
                    <td style="text-align:right;white-space:nowrap">
                        @if ($w->status === 'pending')
                            <form method="POST" action="{{ route('dashboard.referrals.withdrawals', $w) }}" style="display:inline" data-confirm="Have you sent {{ cedi($w->amount) }} to {{ $w->momo_number }}?">@csrf @method('PATCH')<input type="hidden" name="status" value="paid"><button class="btn btn-sm btn-primary">Mark paid</button></form>
                            <form method="POST" action="{{ route('dashboard.referrals.withdrawals', $w) }}" style="display:inline" data-confirm="Decline this withdrawal? The amount goes back to their balance.">@csrf @method('PATCH')<input type="hidden" name="status" value="rejected"><input type="text" name="admin_note" placeholder="Reason (optional)" style="width:150px"><button class="btn-ghost-danger">Decline</button></form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted">No withdrawal requests yet.</td></tr>
            @endforelse
        </tbody>
    </table>
    <div class="card-pad">{{ $withdrawals->links() }}</div>
</div>

<div class="card bb-table-wrap">
    <div class="card-pad" style="padding-bottom:0">
        <h2 style="font-size:17px;margin:0">{{ $search !== '' ? 'Referrers matching “'.$search.'”' : 'Top referrers' }}</h2>
        <p class="muted" style="margin:6px 0 10px">Customer forgot their password? Find them by phone, name or code and reset it. They get the new password by SMS.</p>
        <form method="GET" action="{{ route('dashboard.referrals') }}" style="display:flex;gap:8px;flex-wrap:wrap">
            <input type="search" name="q" value="{{ $search }}" placeholder="Phone, name or code" style="max-width:260px">
            <button class="btn btn-sm btn-primary">Find</button>
            @if ($search !== '')<a class="btn btn-sm" href="{{ route('dashboard.referrals') }}">Clear</a>@endif
        </form>
    </div>
    <table class="bb-table">
        <thead><tr><th>Referrer</th><th>Code</th><th>Referred orders</th><th>Earned</th><th>Paid out</th><th></th></tr></thead>
        <tbody>
            @forelse ($referrers as $r)
                <tr>
                    <td>{{ $r->name }}<br><small class="muted">{{ $r->phone }}</small></td>
                    <td>{{ $r->code }}</td>
                    <td>{{ $r->referred_count }}</td>
                    <td class="num-cell">{{ cedi($r->earned_sum) }}</td>
                    <td class="num-cell">{{ cedi($r->paid_sum) }}</td>
                    <td style="text-align:right;white-space:nowrap">
                        @if ($r->password)
                            <form method="POST" action="{{ route('dashboard.referrals.password', $r) }}" style="display:inline" data-confirm="Reset {{ $r->name }}'s password? A new one will be texted to {{ $r->phone }} and they'll be signed out everywhere.">@csrf<button class="btn btn-sm">Reset password</button></form>
                        @else
                            <small class="muted">No account yet</small>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted">{{ $search !== '' ? 'No referrer matches that.' : 'No referrals yet.' }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
