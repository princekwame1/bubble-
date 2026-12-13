@extends('layouts.shop')
@section('title', 'Refer & Earn — BubblePop')
@section('description', "Share BubblePop with friends".(\App\Support\Referrals::hasDiscount() ? ". They get {$discount} off their first order and you" : " and")." earn {$reward}, withdrawn straight to Mobile Money.")

@section('content')
<section class="page">
    <div class="wrap" style="max-width:640px">
        <h1>Refer &amp; Earn</h1>
        <div class="refer-steps" style="grid-template-columns:repeat(2, 1fr)">
            <div><i>🔗</i><b>Share your link</b><span>Send it on WhatsApp, Snapchat or by SMS.</span></div>
            <div><i>💰</i><b>You earn {{ $reward }}</b><span>When their order is delivered. Withdraw to MoMo anytime.</span></div>
        </div>

        <div class="panel">
            @if ($mode === 'verify')
                <h2 style="margin-bottom:6px">{{ $pending['purpose'] === 'reset' ? 'Reset your password' : 'Confirm your number' }}</h2>
                <p class="refer-muted">Enter the 6-digit code we texted to <b>{{ $pending['phone'] }}</b>. It expires in 10 minutes.</p>
                <form method="POST" action="{{ route('refer.verify') }}">
                    @csrf
                    <label class="field">SMS code<input name="code" class="otp-input" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" placeholder="••••••" required autofocus>@error('code')<span class="err">{{ $message }}</span>@enderror</label>
                    @if ($pending['purpose'] === 'reset')
                        <div class="grid2">
                            <label class="field">New password<input type="password" name="password" autocomplete="new-password" minlength="6" required>@error('password')<span class="err">{{ $message }}</span>@enderror</label>
                            <label class="field">Repeat new password<input type="password" name="password_confirmation" autocomplete="new-password" minlength="6" required></label>
                        </div>
                    @endif
                    <button class="btn-bubble full pink">{{ $pending['purpose'] === 'reset' ? 'Save password & sign in' : 'Confirm & open my earnings' }}</button>
                </form>
                <div class="otp-actions">
                    <form method="POST" action="{{ route('refer.resend') }}">@csrf<button class="refer-link">Send a new code</button></form>
                    <a class="refer-link" href="{{ route('refer', ['mode' => $pending['purpose'] === 'reset' ? 'forgot' : 'register']) }}">Wrong number?</a>
                </div>
            @elseif ($mode === 'forgot')
                <h2 style="margin-bottom:6px">Forgot your password?</h2>
                <p class="refer-muted">Enter your phone number and we'll text you a code to set a new one.</p>
                <form method="POST" action="{{ route('refer.forgot') }}">
                    @csrf
                    <label class="field">Phone number<input name="phone" value="{{ old('phone') }}" placeholder="024 123 4567" autocomplete="tel" required>@error('phone')<span class="err">{{ $message }}</span>@enderror</label>
                    <button class="btn-bubble full pink">Text me a code</button>
                </form>
                <p style="text-align:center;margin:12px 0 0"><a class="refer-link" href="{{ route('refer') }}">Back to sign in</a></p>
            @elseif ($mode === 'register')
                <h2 style="margin-bottom:6px">Create your account</h2>
                <p class="refer-muted">Use the phone number you order with, then choose a password. We'll text you a code to confirm the number.</p>
                <form method="POST" action="{{ route('refer.register') }}">
                    @csrf
                    <div class="grid2">
                        <label class="field">Your name<input name="name" value="{{ old('name') }}" autocomplete="name" required>@error('name')<span class="err">{{ $message }}</span>@enderror</label>
                        <label class="field">Phone number<input name="phone" value="{{ old('phone') }}" placeholder="024 123 4567" autocomplete="tel" required>@error('phone')<span class="err">{{ $message }}</span>@enderror</label>
                    </div>
                    <div class="grid2">
                        <label class="field">Password<input type="password" name="password" autocomplete="new-password" minlength="6" required>@error('password')<span class="err">{{ $message }}</span>@enderror</label>
                        <label class="field">Repeat password<input type="password" name="password_confirmation" autocomplete="new-password" minlength="6" required></label>
                    </div>
                    <button class="btn-bubble full pink">Create account</button>
                </form>
                <p style="text-align:center;margin:12px 0 0"><a class="refer-link" href="{{ route('refer') }}">I have a password, sign in</a></p>
            @else
                <h2 style="margin-bottom:6px">Sign in to your earnings</h2>
                <p class="refer-muted">Use the phone number you order with.</p>
                <form method="POST" action="{{ route('refer.login') }}">
                    @csrf
                    <div class="grid2">
                        <label class="field">Phone number<input name="phone" value="{{ old('phone') }}" placeholder="024 123 4567" autocomplete="tel" required>@error('phone')<span class="err">{{ $message }}</span>@enderror</label>
                        <label class="field">Password<input type="password" name="password" autocomplete="current-password" required>@error('password')<span class="err">{{ $message }}</span>@enderror</label>
                    </div>
                    <button class="btn-bubble full pink">Sign in</button>
                </form>
                <p class="otp-actions"><a class="refer-link" href="{{ route('refer', ['mode' => 'forgot']) }}">Forgot password?</a><a class="refer-link" href="{{ route('refer', ['mode' => 'register']) }}">New here? Create an account</a></p>
            @endif
        </div>
    </div>
</section>
@endsection
