@extends('layouts.shop')
@section('title', 'Checkout — BubblePop')

@section('robots', 'noindex, follow')

@section('content')
<section class="page">
    <div class="wrap">
        <h1>Almost bubbling! 🫧</h1>
        @if ($errors->any())<div class="flash flash-err">Please fix the highlighted fields.@error('cart') {{ $message }}@enderror</div>@endif
        <form method="POST" action="{{ route('checkout.place') }}" class="two">
            @csrf
            <div class="panel">
                <h2 style="margin-bottom:16px">Who's it for?</h2>
                <div class="grid2">
                    <label class="field">Full name<input name="customer_name" value="{{ old('customer_name') }}" required>@error('customer_name')<span class="err">{{ $message }}</span>@enderror</label>
                    <label class="field">Phone number<input name="phone" value="{{ old('phone') }}" placeholder="024 123 4567" required>@error('phone')<span class="err">{{ $message }}</span>@enderror</label>
                </div>
                <label class="field">Email (optional)<input type="email" name="email" value="{{ old('email') }}">@error('email')<span class="err">{{ $message }}</span>@enderror</label>

                <h2 style="margin:10px 0 16px">Where in Accra?</h2>
                <label class="field">Delivery area
                    <select name="delivery_zone_id" required data-zone>
                        <option value="">Choose your area…</option>
                        @foreach ($zones as $z)
                            <option value="{{ $z->id }}" data-fee="{{ $z->fee }}" @selected(old('delivery_zone_id') == $z->id)>{{ $z->name }} · {{ cedi($z->fee) }} · {{ $z->eta }}</option>
                        @endforeach
                    </select>
                    @error('delivery_zone_id')<span class="err">{{ $message }}</span>@enderror
                </label>
                <label class="field">House / street / GPS address<input name="address" value="{{ old('address') }}" placeholder="e.g. GA-123-4567, Oxford St." required>@error('address')<span class="err">{{ $message }}</span>@enderror</label>
                <label class="field">Nearest landmark (optional)<input name="landmark" value="{{ old('landmark') }}" placeholder="e.g. Opposite the Shell filling station"></label>

                <h2 style="margin:10px 0 6px">How will you pay?</h2>
                <div class="paycards">
                    <label class="paycard"><input type="radio" name="payment_method" value="momo" @checked(old('payment_method', 'momo') === 'momo')><span><em>📱</em>Mobile Money</span></label>
                    <label class="paycard"><input type="radio" name="payment_method" value="cod" @checked(old('payment_method') === 'cod')><span><em>💵</em>Cash on delivery</span></label>
                </div>
                <label class="field">Note for the rider (optional)<textarea name="note" rows="2">{{ old('note') }}</textarea></label>
                @if ($referral)
                    <label class="field">Referral code (optional)<input name="referral_code" value="{{ old('referral_code', $referral['code']) }}" placeholder="e.g. AMAX7K2P" style="text-transform:uppercase" data-ref-code>
                        @if (\App\Support\Referrals::hasDiscount())<small style="color:var(--ink-soft);font-weight:600">Friends of BubblePop customers get {{ $referral['label'] }} off their first order.</small>@endif
                        @error('referral_code')<span class="err">{{ $message }}</span>@enderror
                    </label>
                @endif
            </div>

            <div class="panel" style="position:sticky;top:110px">
                <h2 style="margin-bottom:10px">Your order</h2>
                @foreach ($lines as $l)
                    <div class="sum-row"><span>{{ $l['qty'] }} × {{ $l['product']->name }}</span><span>{{ cedi($l['line']) }}</span></div>
                @endforeach
                <div class="sum-row" style="border-top:2px dashed #e6eef8;margin-top:6px;padding-top:12px"><span>Subtotal</span><span>{{ cedi($subtotal) }}</span></div>
                <div class="sum-row"><span>Delivery</span><span data-fee-out>Pick an area</span></div>
                @if ($referral)<div class="sum-row" data-discount-row hidden><span>Friend discount 🎁</span><span data-discount-out></span></div>@endif
                <div class="sum-row total"><span>Total</span><span data-total-out>{{ cedi($subtotal) }}</span></div>
                <button class="btn-bubble full big pink" style="margin-top:18px" data-blast>Place order 🎉</button>
                <p style="font-size:13px;color:var(--ink-soft);font-weight:600;margin-top:12px;text-align:center">Mobile Money is paid securely through Paystack (MTN MoMo, Telecel Cash, AirtelTigo Money). You'll be taken to the payment page after placing your order.</p>
            </div>
        </form>
    </div>
</section>
@endsection

@push('scripts')
<script>
(function () {
    var sel = document.querySelector('[data-zone]'), sub = {{ $subtotal }};
    var rule = @json($referral['rule'] ?? null), code = document.querySelector('[data-ref-code]');
    function discount() {
        if (!rule || !code || !code.value.trim()) return 0;
        var d = rule.type === 'percent' ? sub * Math.min(rule.value, 100) / 100 : rule.value;
        return Math.round(Math.max(0, Math.min(d, sub)) * 100) / 100;
    }
    var fmt = function (n) { return 'GH₵ ' + n.toLocaleString('en-GH', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
    function update() {
        var opt = sel.options[sel.selectedIndex], fee = opt && opt.dataset.fee ? parseFloat(opt.dataset.fee) : null;
        document.querySelector('[data-fee-out]').textContent = fee === null ? 'Pick an area' : fmt(fee);
        var d = discount(), row = document.querySelector('[data-discount-row]');
        if (row) { row.hidden = !d; document.querySelector('[data-discount-out]').textContent = '− ' + fmt(d); }
        document.querySelector('[data-total-out]').textContent = fmt(sub - d + (fee || 0));
    }
    sel.addEventListener('change', update);
    if (code) code.addEventListener('input', update);
    update();
})();
</script>
@endpush
