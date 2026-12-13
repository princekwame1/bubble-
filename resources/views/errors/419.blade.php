@extends('layouts.shop')
@section('title', 'Page expired — BubblePop')
@section('robots', 'noindex, follow')

@section('content')
<section class="page error-page">
    <div class="wrap">
        <div class="panel empty">
            <img src="{{ asset('img/bubble-gun.png') }}" alt="">
            <h1>This page timed out</h1>
            <p>The page was open for a while, so we refreshed it for your security. Please go back and try again.</p>
            <a class="btn-bubble" href="{{ url()->previous() !== url()->current() ? url()->previous() : route('home') }}">Go back</a>
        </div>
    </div>
</section>
@endsection
