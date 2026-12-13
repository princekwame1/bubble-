@extends('layouts.admin')
@section('title', 'Payment Settings')

@section('content')
<div class="page-head">
    <h1 class="section-title">Payment Settings</h1>
</div>

<form class="card card-pad" method="POST" action="{{ route('dashboard.settings.update') }}" autocomplete="off">
    @csrf @method('PUT')
    <h2 style="font-size:17px;margin:0 0 6px">Paystack (Mobile Money)</h2>
    <p class="muted" style="margin:0 0 18px">
        Find your keys in Paystack under <strong>Settings → API Keys &amp; Webhooks</strong>.
        Status:
        @if ($mode)
            <strong>connected ({{ $mode }} mode)</strong>
        @else
            <strong>not configured</strong>. Mobile Money checkout is off until a secret key is saved.
        @endif
    </p>

    <div class="bb-form">
        <div class="full">
            <label>Secret key {{ $secretHint ? '(leave empty to keep current)' : '' }}</label>
            @if ($secretHint)<div class="muted" style="margin-bottom:6px;font-family:monospace">Current: {{ $secretHint }}{{ $secretFromDb ? '' : ' (from .env)' }}</div>@endif
            <input type="password" name="secret_key" placeholder="sk_live_..." autocomplete="new-password" spellcheck="false">
        </div>
        <div class="full">
            <label>Public key</label>
            <input type="text" name="public_key" value="{{ old('public_key', $publicKey) }}" placeholder="pk_live_..." spellcheck="false">
        </div>
        <div class="full">
            <label>Webhook URL (paste into Paystack)</label>
            <input type="text" value="{{ route('payment.webhook') }}" readonly onclick="this.select()">
        </div>
        <div class="full">
            <label>Callback URL</label>
            <input type="text" value="{{ route('payment.callback') }}" readonly onclick="this.select()">
        </div>
    </div>

    <div style="margin-top:22px;display:flex;gap:10px">
        <button class="btn btn-primary">Save Paystack settings</button>
    </div>
</form>

@if ($secretFromDb)
    <form method="POST" action="{{ route('dashboard.settings.clear-secret') }}" style="margin-top:12px" data-confirm="Remove the saved secret key? Mobile Money checkout stops unless a key is set in .env.">
        @csrf @method('DELETE')
        <button class="btn-ghost-danger">Remove saved secret key</button>
    </form>
@endif
@endsection
