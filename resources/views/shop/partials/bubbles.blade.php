{{-- Floating, rising bubbles. Place inside a position:relative element. --}}
@php $count = $count ?? 30; @endphp
<div class="hero-bubbles" aria-hidden="true">
    @for ($i = 0; $i < $count; $i++)
        @php
            $x = ($i * 37) % 100;
            $size = 18 + ($i * 53) % 95;
            $dur = 8 + ($i * 7) % 11;
            $delay = -(($i * 13) % ($dur * 10)) / 10;
        @endphp
        <span style="left: {{ $x }}%; width: {{ $size }}px; height: {{ $size }}px; animation-delay: {{ $delay }}s, {{ $delay }}s; animation-duration: {{ $dur }}s, {{ 3 + $i % 4 }}s"></span>
    @endfor
</div>
