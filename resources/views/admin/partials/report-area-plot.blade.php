@php
    $series = $values->values();
    $scaleValues = $mini ? collect($paymentChartSeries)->collapse() : $series;
    $floor = min(0, (float) $scaleValues->min());
    $ceiling = max($floor + 1, (float) $scaleValues->max(), 0);
    [$left, $right, $top, $bottom] = $mini ? [2, 318, 5, 60] : [76, 980, 32, 205];
    $yFor = fn ($value) => round($bottom - ($value - $floor) / ($ceiling - $floor) * ($bottom - $top), 2);
    $points = $series->map(fn ($value, $i) => [
        round($series->count() > 1 ? $left + $i / ($series->count() - 1) * ($right - $left) : ($left + $right) / 2, 2),
        $yFor($value),
    ]);
    $line = '';
    foreach ($points as $i => [$x, $y]) {
        $line .= $i === 0 ? "M $x $y" : " L $x $y";
    }
    $zeroY = $yFor(0);
    $area = $points->count() > 1 ? $line . ' L ' . $points->last()[0] . ' ' . $zeroY . ' L ' . $points->first()[0] . ' ' . $zeroY . ' Z' : '';
    $format = fn ($value) => ($metric === 'payments' ? '₱' : '') . number_format($value, $metric === 'payments' ? 2 : 0);
    $labelStep = max(1, (int) ceil(($series->count() - 1) / 7));
@endphp
<svg class="{{ $mini ? 'report-mini-plot' : 'report-main-plot' }}" viewBox="{{ $mini ? '0 0 320 64' : '0 0 1000 238' }}" @if($mini) preserveAspectRatio="none" aria-hidden="true" @else role="img" aria-label="{{ $chartTitle }}: {{ $format($total) }} in the selected period" @endif>
    <defs><linearGradient id="report-fill-{{ $plotId }}" x2="0" y2="100%"><stop stop-color="currentColor" stop-opacity=".32"/><stop offset="1" stop-color="currentColor" stop-opacity=".025"/></linearGradient></defs>
    @unless($mini)
        @for($tick = 0; $tick <= 4; $tick++)
            @php($tickY = $top + ($bottom - $top) * $tick / 4)
            <line class="report-plot-grid" x1="{{ $left }}" x2="{{ $right }}" y1="{{ $tickY }}" y2="{{ $tickY }}"/>
            <text class="report-plot-label" x="{{ $left - 9 }}" y="{{ $tickY + 4 }}" text-anchor="end">{{ ($metric === 'payments' ? '₱' : '') . number_format($ceiling - ($ceiling - $floor) * $tick / 4, $metric !== 'payments' && $ceiling - $floor < 4 ? 2 : 0) }}</text>
        @endfor
    @endunless
    @if($area)<path d="{{ $area }}" fill="url(#report-fill-{{ $plotId }})"/>@endif
    @if($line)<path class="report-plot-line" d="{{ $line }}"/>@endif
    @if($mini)
        <line class="report-plot-grid" x1="{{ $left }}" x2="{{ $right }}" y1="{{ $zeroY }}" y2="{{ $zeroY }}"/>
        @foreach($points as [$x, $y])
            <circle fill="currentColor" cx="{{ $x }}" cy="{{ $y }}" r="1.6"/>
        @endforeach
    @endif
    @unless($mini)
        @foreach($points as $i => [$x, $y])
            @php($showPoint = $i === 0 || ($series->count() - 1 - $i) % $labelStep === 0)
            <circle class="report-plot-point" cx="{{ $x }}" cy="{{ $y }}" r="{{ $showPoint ? 4 : 2 }}"><title>{{ $chartLabels[$i] }}: {{ $format($series[$i]) }}</title></circle>
            @if($showPoint)
                <text class="report-plot-label" x="{{ $x }}" y="226" text-anchor="{{ $loop->first ? 'start' : ($loop->last ? 'end' : 'middle') }}">{{ $chartLabels[$i] }}</text>
                @if(!$loop->first && !$loop->last)
                    <text class="report-plot-value" x="{{ $x }}" y="{{ $y - 11 }}" text-anchor="middle">{{ $format($series[$i]) }}</text>
                @endif
            @endif
        @endforeach
    @endunless
</svg>
