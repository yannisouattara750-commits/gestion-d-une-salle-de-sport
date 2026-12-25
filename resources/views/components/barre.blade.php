@props(['inscrits', 'capacite', 'decor' => false])
@php
    // Une barre d'haltérophilie qui se charge : 5 disques par côté, du plus lourd au plus léger.
    $charges = $capacite ? (int) min(10, round($inscrits / $capacite * 10)) : 0;
    if ($inscrits > 0 && $charges === 0) $charges = 1;
    if ($inscrits < $capacite && $charges === 10) $charges = 9;
    $disques = [['d25', 7, 36], ['d20', 6, 36], ['d15', 5, 30], ['d10', 4, 25], ['d5', 3, 18]];
@endphp
<svg {{ $attributes->class('barre') }} viewBox="0 0 160 40" width="160" height="40" @if ($decor) aria-hidden="true" @else role="img" aria-label="{{ $inscrits }} inscrits sur {{ $capacite }} places" @endif>
    <rect class="tige" x="2" y="18.5" width="156" height="3" rx="1.5"/>
    @php $x = 0; @endphp
    @foreach ($disques as $i => [$classe, $l, $h])
        <rect class="disque {{ $charges > $i * 2 ? $classe : 'vide' }}" x="{{ 45 - $x - $l }}" y="{{ 20 - $h / 2 }}" width="{{ $l }}" height="{{ $h }}" rx="1.5"/>
        <rect class="disque {{ $charges > $i * 2 + 1 ? $classe : 'vide' }}" x="{{ 115 + $x }}" y="{{ 20 - $h / 2 }}" width="{{ $l }}" height="{{ $h }}" rx="1.5"/>
        @php $x += $l + 1.5; @endphp
    @endforeach
    <rect class="bague" x="46" y="15" width="3" height="10"/><rect class="bague" x="111" y="15" width="3" height="10"/>
</svg>
