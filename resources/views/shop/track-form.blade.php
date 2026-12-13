@extends('layouts.shop')
@section('title', 'Track your order — BubblePop')

@section('content')
<section class="page">
    <div class="wrap" style="max-width:560px">
        <h1>Track your bubbles 🛵</h1>
        <form class="panel" method="GET" action="{{ route('track.form') }}">
            @isset($notFound)<div class="flash flash-err">We couldn't find that order code. Check it and try again.</div>@endisset
            <label class="field">Order code<input name="code" value="{{ request('code') }}" placeholder="BB-XXXXXX" required style="text-transform:uppercase"></label>
            <button class="btn-bubble full">Find my order</button>
        </form>
    </div>
</section>
@endsection
