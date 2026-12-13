{{-- Illustrated park scene: kids and grown-ups blasting bubbles. Pure SVG + CSS animation. --}}
@php
    // One cartoon person. Feet at (0,0); $s scales, $flip mirrors to face left.
    $person = function ($x, $y, $s, $o) {
        $flip = ! empty($o['flip']) ? -1 : 1;
        $skin = $o['skin']; $shirt = $o['shirt']; $pants = $o['pants']; $hair = $o['hair'];
        $hairShape = match ($o['hairStyle'] ?? 'short') {
            'puffs' => "<circle cx='-30' cy='-222' r='16' fill='$hair'/><circle cx='30' cy='-222' r='16' fill='$hair'/><path d='M-34 -200 a34 34 0 0 1 68 0 q-34 -14 -68 0z' fill='$hair'/>",
            'long' => "<path d='M-38 -190 a38 40 0 0 1 76 0 l4 60 q-12 6 -18 -4 l-4 -50 q-20 -14 -36 -14 q-16 0 -36 14 l-4 50 q-6 10 -18 4z' fill='$hair'/>",
            'cap' => "<path d='M-36 -200 a36 34 0 0 1 72 0z' fill='{$o['cap']}'/><rect x='20' y='-206' width='36' height='9' rx='4' fill='{$o['cap']}'/>",
            'bald' => "<path d='M-34 -196 q-4 -10 6 -12 M34 -196 q4 -10 -6 -12' stroke='$hair' stroke-width='8' fill='none' stroke-linecap='round'/>",
            default => "<path d='M-34 -196 a34 34 0 0 1 68 0 q-30 -12 -68 0z' fill='$hair'/>",
        };
        $skirt = ! empty($o['skirt']) ? "<path d='M-34 -80 L34 -80 L46 -40 L-46 -40z' fill='$shirt'/>" : '';
        $legH = ! empty($o['skirt']) ? -45 : -75;

        return "<g transform='translate($x $y) scale(".($s * $flip)." $s)'>
            <g class='".($o['hop'] ?? '')."'>
            <line x1='-13' y1='$legH' x2='-17' y2='-4' stroke='$pants' stroke-width='15' stroke-linecap='round'/>
            <line x1='13' y1='$legH' x2='17' y2='-4' stroke='$pants' stroke-width='15' stroke-linecap='round'/>
            <ellipse cx='-20' cy='0' rx='14' ry='7' fill='#1b2a4a'/><ellipse cx='20' cy='0' rx='14' ry='7' fill='#1b2a4a'/>
            <rect x='-32' y='-162' width='64' height='96' rx='28' fill='$shirt'/>
            $skirt
            <circle cx='0' cy='-120' r='7' fill='rgba(255,255,255,.5)'/>
            <line x1='-26' y1='-135' x2='-46' y2='-90' stroke='$skin' stroke-width='13' stroke-linecap='round'/>
            <g class='arm-wave'>
                <line x1='22' y1='-138' x2='72' y2='-138' stroke='$skin' stroke-width='13' stroke-linecap='round'/>
                <use href='#bb-gun' x='58' y='-176' width='86' height='70'/>
            </g>
            <rect x='-10' y='-170' width='20' height='16' fill='$skin'/>
            <circle cx='0' cy='-198' r='36' fill='$skin'/>
            $hairShape
            <circle cx='-12' cy='-198' r='4.5' fill='#1b2a4a'/><circle cx='14' cy='-198' r='4.5' fill='#1b2a4a'/>
            <circle cx='-22' cy='-184' r='6' fill='#ff8fb0' opacity='.6'/><circle cx='24' cy='-184' r='6' fill='#ff8fb0' opacity='.6'/>
            <path d='M-10 -180 q11 13 22 0' stroke='#1b2a4a' stroke-width='4' fill='#fff' stroke-linecap='round'/>
            </g></g>";
    };

    // Bubble stream leaving a gun muzzle at ($mx,$my) heading in $dir (1 right, -1 left)
    $stream = function ($mx, $my, $dir, $n = 7) {
        $out = '';
        for ($i = 0; $i < $n; $i++) {
            $r = 7 + ($i * 37 % 15);
            $tx = $dir * (160 + ($i * 53 % 170));
            $ty = -(120 + ($i * 71 % 200));
            $delay = round($i * 3.2 / $n, 2);
            $out .= "<circle class='sb' cx='$mx' cy='$my' r='$r' fill='url(#bb-bub)' stroke='rgba(255,255,255,.9)' stroke-width='1.5' style='--tx:{$tx}px;--ty:{$ty}px;animation-delay:-{$delay}s;transform-box:fill-box;transform-origin:center'/>";
        }

        return $out;
    };
@endphp
<svg class="scene" viewBox="0 0 1200 520" role="img" aria-label="Kids and parents laughing and blasting bubbles in the park">
    <defs>
        <linearGradient id="bb-sky" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#7cc8ff"/><stop offset="1" stop-color="#dff3ff"/></linearGradient>
        <radialGradient id="bb-bub" cx=".35" cy=".3" r=".75">
            <stop offset="0" stop-color="#fff" stop-opacity=".95"/><stop offset=".18" stop-color="#fff" stop-opacity=".15"/>
            <stop offset=".6" stop-color="#9be7ff" stop-opacity=".18"/><stop offset=".85" stop-color="#ff9ad5" stop-opacity=".45"/><stop offset="1" stop-color="#fff59d" stop-opacity=".7"/>
        </radialGradient>
        <symbol id="bb-gun" viewBox="0 0 86 70">
            <rect x="34" y="40" width="16" height="26" rx="6" fill="#64c4ff" stroke="#1565c0" stroke-width="2"/>
            <path d="M10 14 h50 a14 14 0 0 1 0 28 h-50z" fill="#1e88e5"/>
            <rect x="48" y="36" width="12" height="24" rx="5" fill="#ffc22e" transform="rotate(14 54 48)"/>
            <rect x="18" y="4" width="30" height="10" rx="5" fill="#ffc22e"/>
            <circle cx="72" cy="28" r="15" fill="#ffc22e"/><circle cx="74" cy="28" r="9" fill="#ff7a1a"/><circle cx="74" cy="28" r="3.5" fill="#ffc22e"/>
            <circle cx="28" cy="27" r="5" fill="#fff" opacity=".8"/>
        </symbol>
    </defs>

    <rect width="1200" height="520" fill="url(#bb-sky)"/>
    <g class="sunrot"><circle cx="1080" cy="90" r="50" fill="#ffd54a"/>
        @for ($i = 0; $i < 12; $i++)<rect x="1076" y="10" width="8" height="22" rx="4" fill="#ffd54a" transform="rotate({{ $i * 30 }} 1080 90)"/>@endfor
    </g>
    <g class="cloud" style="animation-delay:-6s"><ellipse cx="120" cy="90" rx="60" ry="24" fill="#fff"/><ellipse cx="160" cy="74" rx="40" ry="26" fill="#fff"/><ellipse cx="90" cy="80" rx="30" ry="20" fill="#fff"/></g>
    <g class="cloud" style="animation-delay:-19s;animation-duration:42s"><ellipse cx="120" cy="150" rx="50" ry="18" fill="#fff" opacity=".85"/><ellipse cx="150" cy="138" rx="32" ry="20" fill="#fff" opacity=".85"/></g>

    {{-- Hills & trees --}}
    <path d="M0 380 Q200 300 420 370 T860 350 T1200 360 V520 H0z" fill="#7ad98a"/>
    <path d="M0 430 Q300 380 600 430 T1200 420 V520 H0z" fill="#4cc96b"/>
    <g><rect x="70" y="290" width="16" height="80" rx="6" fill="#8d5a2b"/><circle cx="78" cy="275" r="46" fill="#2fae55"/><circle cx="50" cy="300" r="30" fill="#2fae55"/><circle cx="108" cy="300" r="30" fill="#2fae55"/></g>
    <g><rect x="1110" y="300" width="14" height="70" rx="6" fill="#8d5a2b"/><circle cx="1117" cy="290" r="38" fill="#2fae55"/></g>
    @for ($i = 0; $i < 9; $i++)<circle cx="{{ 160 + $i * 120 }}" cy="{{ 470 + ($i % 3) * 12 }}" r="7" fill="{{ ['#ff4d8d','#ffc22e','#fff','#8e5cff'][$i % 4] }}"/>@endfor

    {{-- Picnic blanket --}}
    <path d="M470 470 l170 -20 l60 40 l-180 25z" fill="#ff7a1a" opacity=".9"/>
    <path d="M500 466 l150 -18 M530 478 l150 -18 M560 490 l130 -16" stroke="#ffc22e" stroke-width="6"/>

    {{-- Bubble streams (behind the people) --}}
    {!! $stream(390, 322, 1, 8) !!}
    {!! $stream(626, 380, 1, 6) !!}
    {!! $stream(808, 415, 1, 5) !!}
    {!! $stream(820, 322, -1, 8) !!}
    {!! $stream(1007, 399, -1, 6) !!}

    {{-- Grown-ups and kids --}}
    {!! $person(260, 470, 1.0, ['skin' => '#8d5524', 'shirt' => '#1e88e5', 'pants' => '#1b2a4a', 'hair' => '#1b1b1b', 'hairStyle' => 'cap', 'cap' => '#ff4d8d']) !!}
    {!! $person(540, 478, .66, ['skin' => '#6b3e1f', 'shirt' => '#ffc22e', 'pants' => '#8e5cff', 'hair' => '#1b1b1b', 'hairStyle' => 'puffs', 'skirt' => true, 'hop' => 'kid-bounce']) !!}
    {!! $person(950, 470, 1.0, ['skin' => '#a0653a', 'shirt' => '#ff4d8d', 'pants' => '#1e88e5', 'hair' => '#2b1a10', 'hairStyle' => 'long', 'flip' => true]) !!}
    {!! $person(1085, 488, .6, ['skin' => '#8d5524', 'shirt' => '#20c997', 'pants' => '#1b2a4a', 'hair' => '#1b1b1b', 'hairStyle' => 'short', 'flip' => true, 'hop' => 'kid-bounce d2']) !!}
    {!! $person(740, 492, .52, ['skin' => '#c68642', 'shirt' => '#ff7a1a', 'pants' => '#1e88e5', 'hair' => '#1b1b1b', 'hairStyle' => 'short', 'hop' => 'kid-bounce d3']) !!}
</svg>
