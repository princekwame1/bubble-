<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign in — Bubble Blast</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&family=Nunito:wght@500;700;800&display=swap">
    <link rel="stylesheet" href="{{ asset('css/shop.css') }}?v={{ filemtime(public_path('css/shop.css')) }}">
</head>
<body class="login-page">
    <div class="bubble-layer" aria-hidden="true"></div>
    <form class="login-card" method="POST" action="{{ url('/login') }}">
        @csrf
        <img src="{{ asset('img/bubble-gun.gif') }}" alt="" class="login-gun">
        <h1>Shop dashboard</h1>
        <p>Sign in to manage orders and deliveries.</p>
        @error('email')<div class="flash flash-err">{{ $message }}</div>@enderror
        <label>Email<input type="email" name="email" value="{{ old('email') }}" required autofocus></label>
        <label>Password<input type="password" name="password" required></label>
        <label class="check"><input type="checkbox" name="remember"> Keep me signed in</label>
        <button class="btn-bubble big">Sign in</button>
        <a href="{{ route('home') }}" class="login-back">← Back to the shop</a>
    </form>
    <script src="{{ asset('js/bubbles.js') }}?v={{ filemtime(public_path('js/bubbles.js')) }}"></script>
</body>
</html>
