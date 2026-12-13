@extends('layouts.shop')
@section('title', 'Page not found — BubblePop')
@section('robots', 'noindex, follow')

@section('content')
<section class="page with-bubbles error-page">
    @include('shop.partials.bubbles', ['count' => 18])
    <div class="wrap">
        <div class="panel empty">
            <img src="{{ asset('img/bubble-gun.png') }}" alt="">
            <h1>Pop! This page burst.</h1>
            <p>We couldn't find that page. It may have moved, or the link is wrong.</p>
            <a class="btn-bubble" href="{{ route('home') }}#shop">Shop bubble guns</a>
        </div>
    </div>
</section>
@endsection
