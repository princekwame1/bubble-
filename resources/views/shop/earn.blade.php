@extends('layouts.shop')
@section('title', 'My earnings — BubblePop')
@section('robots', 'noindex, nofollow')

@php
    $refLabels = ['pending' => ['Waiting for delivery', 'unpaid-badge'], 'earned' => ['Earned', 'paid-badge'], 'void' => ['Cancelled', 'unpaid-badge']];
    $wdLabels = ['pending' => 'Processing', 'paid' => 'Sent', 'rejected' => 'Declined'];
    $share = "Get {$discount} off your first BubblePop bubble blaster with my link: ".$referrer->link();
@endphp

@section('content')
<section class="page">
    <div class="wrap" style="max-width:880px">
        <div class="refer-head">
            <h1>Hi {{ strtok($referrer->name, ' ') }}, here's what you've earned</h1>
            <a class="refer-link" href="#profile">My profile</a>
        </div>

        <div class="earn-stats">
            <div class="earn-stat main"><span>Available to withdraw</span><b>{{ cedi($balance) }}</b></div>
            <div class="earn-stat"><span>Waiting for delivery</span><b>{{ cedi($pending) }}</b></div>
            <div class="earn-stat"><span>Total earned</span><b>{{ cedi($earned) }}</b></div>
            <div class="earn-stat"><span>Sent to MoMo</span><b>{{ cedi($withdrawn) }}</b></div>
        </div>

        <div class="panel">
            <h2 style="margin-bottom:6px">Your referral link</h2>
            <p class="refer-muted">@if (\App\Support\Referrals::hasDiscount())Friends get <b>{{ $discount }}</b> off their first order. @endif You earn <b>{{ $reward }}</b> for each friend's order once it's delivered.</p>
            <div class="refer-share">
                <input type="text" value="{{ $referrer->link() }}" readonly data-ref-link onclick="this.select()">
                <button type="button" class="btn-bubble" data-copy>Copy</button>
                <a class="btn-bubble ghost" target="_blank" rel="noopener" href="https://wa.me/?text={{ rawurlencode($share) }}">WhatsApp</a>
            </div>
            <p class="refer-muted" style="margin-top:8px">Or share your code: <b>{{ $referrer->code }}</b></p>
        </div>

        <div class="two" style="margin-top:20px;align-items:start">
            <div class="panel">
                <h2 style="margin-bottom:12px">Withdraw to Mobile Money</h2>
                @if ($balance >= $minWithdrawal)
                    <form method="POST" action="{{ route('earn.withdraw') }}">
                        @csrf
                        <label class="field">Amount (GH₵)<input type="number" name="amount" step="0.01" min="{{ $minWithdrawal }}" max="{{ $balance }}" value="{{ old('amount', $balance) }}" required>@error('amount')<span class="err">{{ $message }}</span>@enderror</label>
                        <label class="field">Network
                            <select name="momo_network" required>
                                @foreach (\App\Models\ReferralWithdrawal::NETWORKS as $k => $label)
                                    <option value="{{ $k }}" @selected(old('momo_network') === $k)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="field">MoMo number<input name="momo_number" value="{{ old('momo_number', $referrer->phone) }}" required>@error('momo_number')<span class="err">{{ $message }}</span>@enderror</label>
                        <label class="field">Name on the MoMo account<input name="momo_name" value="{{ old('momo_name', $referrer->name) }}" required>@error('momo_name')<span class="err">{{ $message }}</span>@enderror</label>
                        <button class="btn-bubble full pink">Request withdrawal</button>
                    </form>
                @else
                    <p class="refer-muted">You can withdraw once you have at least <b>{{ cedi($minWithdrawal) }}</b>. Keep sharing your link! 🫧</p>
                @endif

                @if ($withdrawals->isNotEmpty())
                    <h3 style="margin:18px 0 8px">Withdrawals</h3>
                    @foreach ($withdrawals as $w)
                        <div class="sum-row">
                            <span>{{ $w->created_at->format('j M') }} · {{ $w->network_label }}<br><small class="refer-muted">{{ $wdLabels[$w->status] }}{{ $w->status === 'rejected' && $w->admin_note ? ': '.$w->admin_note : '' }}</small></span>
                            <span>{{ cedi($w->amount) }}</span>
                        </div>
                    @endforeach
                @endif
            </div>

            <div class="panel">
                <h2 style="margin-bottom:12px">Friends who ordered</h2>
                @forelse ($orders as $o)
                    <div class="sum-row">
                        <span>{{ strtok($o->customer_name, ' ') }} · {{ $o->created_at->format('j M') }}<br><span class="{{ $refLabels[$o->referral_status][1] }}">{{ $refLabels[$o->referral_status][0] }}</span></span>
                        <span>{{ $o->referral_status === 'void' ? '—' : '+'.cedi($o->referral_reward) }}</span>
                    </div>
                @empty
                    <p class="refer-muted">No referrals yet. Share your link to start earning.</p>
                @endforelse
            </div>
        </div>

        <div class="panel profile-panel" id="profile" style="margin-top:20px">
            <div class="profile-top">
                <span class="acct-avatar big" aria-hidden="true">{{ $referrer->initial() }}</span>
                <div>
                    <h2>My profile</h2>
                    <p class="refer-muted" style="margin:0">Member since {{ $referrer->created_at->format('j F Y') }}</p>
                </div>
            </div>

            <form method="POST" action="{{ route('earn.profile') }}">
                @csrf
                <div class="grid2">
                    <label class="field">Your name<input name="name" value="{{ old('name', $referrer->name) }}" maxlength="120" autocomplete="name" required>@error('name')<span class="err">{{ $message }}</span>@enderror</label>
                    <label class="field">Phone number<input value="{{ $referrer->phone }}" readonly disabled><small class="refer-muted">You sign in with this number, so it can't be changed here.</small></label>
                </div>
                <label class="field">Referral code<input value="{{ $referrer->code }}" readonly disabled></label>
                <button class="btn-bubble">Save profile</button>
            </form>

            <details class="profile-pw" @if ($errors->hasAny(['current_password', 'password'])) open @endif>
                <summary>Change password</summary>
                <form method="POST" action="{{ route('earn.password') }}" style="margin-top:14px">
                    @csrf
                    <label class="field">Current password<input type="password" name="current_password" autocomplete="current-password" required>@error('current_password')<span class="err">{{ $message }}</span>@enderror</label>
                    <div class="grid2">
                        <label class="field">New password<input type="password" name="password" autocomplete="new-password" minlength="6" required>@error('password')<span class="err">{{ $message }}</span>@enderror</label>
                        <label class="field">Repeat new password<input type="password" name="password_confirmation" autocomplete="new-password" minlength="6" required></label>
                    </div>
                    <button class="btn-bubble">Save new password</button>
                </form>
            </details>

            <form method="POST" action="{{ route('earn.logout') }}" class="profile-out">@csrf<button class="btn-bubble ghost">Sign out</button></form>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
document.querySelector('[data-copy]').addEventListener('click', function () {
    var input = document.querySelector('[data-ref-link]'), btn = this;
    input.select();
    (navigator.clipboard ? navigator.clipboard.writeText(input.value) : Promise.resolve(document.execCommand('copy')))
        .then(function () { btn.textContent = 'Copied!'; setTimeout(function () { btn.textContent = 'Copy'; }, 1800); });
});
</script>
@endpush
