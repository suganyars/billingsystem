@php
    $n = count($trend);
    $max = max(1, max(array_column($trend, 'units') ?: [0]));
    $w = 600; $h = 160;
    $points = collect($trend)->map(fn ($t, $i) =>
        round($i * ($w / max(1, $n - 1)), 1).','.round($h - 8 - ($t['units'] / $max) * ($h - 16), 1)
    )->implode(' ');
@endphp

<h2 style="margin-top:20px">Daily Usage Trend (last 30 days)</h2>
<div class="chart">
    <svg viewBox="0 0 {{ $w }} {{ $h }}" preserveAspectRatio="none">
        <polyline points="{{ $points }}" fill="none" stroke="#2f6fb5" stroke-width="2" vector-effect="non-scaling-stroke"/>
    </svg>
    <div class="axis">
        <span>{{ $trend[0]['date'] ?? '' }}</span>
        <span>peak {{ number_format($max) }} units/day</span>
        <span>{{ $trend[$n - 1]['date'] ?? '' }}</span>
    </div>
</div>