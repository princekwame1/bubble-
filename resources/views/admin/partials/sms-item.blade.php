<li>
    <div class="sms-head">
        <div>
            <b style="font-weight:500">{{ $sms->label }}</b>
            <span class="muted">→ {{ $sms->to }}</span>
            @if (! empty($showOrder) && $sms->order)
                · <a href="{{ route('dashboard.orders.show', $sms->order) }}">{{ $sms->order->code }}</a>
            @endif
        </div>
        <span class="st st-{{ $sms->status }}">{{ $sms->status_label }}</span>
    </div>
    <div class="sms-body">{{ $sms->body }}</div>
    <div class="sms-head">
        <span class="muted">
            Queued {{ $sms->created_at->format('j M, g:ia') }}
            @if ($sms->sent_at) · sent {{ $sms->sent_at->format('j M, g:ia') }}@endif
            @if ($sms->attempts > 1) · {{ $sms->attempts }} attempts @endif
            @if ($sms->provider_id) · ID {{ $sms->provider_id }}@endif
        </span>
        @if ($sms->canResend())
            <form method="POST" action="{{ route('dashboard.sms.resend', $sms) }}" onsubmit="return confirm('Send this text again to {{ $sms->to }}?')">
                @csrf
                <button class="btn-resend">↻ Resend</button>
            </form>
        @endif
    </div>
    @if ($sms->error && $sms->status !== 'sent')<div class="sms-error">{{ $sms->error }}</div>@endif
</li>
