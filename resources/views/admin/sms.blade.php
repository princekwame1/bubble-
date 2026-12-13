@extends('layouts.admin')
@section('title', 'SMS Log')

@section('content')
<div class="page-head">
    <div>
        <h1 class="section-title">SMS Log</h1>
        <p class="muted" style="margin:6px 0 0">Every text sent through TextTango. "Sent" means TextTango accepted it for delivery. Resend anything that failed.</p>
    </div>
</div>

<div class="bb-filters">
    <a class="bb-pill {{ request('status') ? '' : 'on' }}" href="{{ route('dashboard.sms') }}">All <small>{{ $counts->sum() }}</small></a>
    @foreach (\App\Models\SmsMessage::STATUSES as $k => $label)
        <a class="bb-pill {{ request('status') === $k ? 'on' : '' }}" href="{{ route('dashboard.sms', ['status' => $k]) }}">{{ $label }} <small>{{ $counts[$k] ?? 0 }}</small></a>
    @endforeach
    <form class="bb-search" method="GET">
        @if (request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search phone, message or type">
    </form>
</div>

<div class="card card-pad">
    @if ($messages->isEmpty())
        <p class="muted" style="text-align:center;padding:30px">No texts found.</p>
    @else
        <ul class="sms-list">
            @foreach ($messages as $sms)
                @include('admin.partials.sms-item', ['sms' => $sms, 'showOrder' => true])
            @endforeach
        </ul>
    @endif
</div>
{{ $messages->links() }}
@endsection
