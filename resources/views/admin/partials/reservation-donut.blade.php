@php
    $counts = $reservationStatusCounts ?? [];
    $reservationTotal = array_sum($counts);
    $palette = ['confirmed' => '#ff9215', 'pending' => '#ffd34f', 'cancelled' => '#292b28'];
    $otherColors = ['#bcbdb9', '#dedfdb', '#989b94'];
    $offset = 0;
@endphp
<article class="panel reservation-donut-panel">
    <h2>Reservation status</h2>
    <div class="reservation-donut-layout">
        <div class="reservation-donut-graphic">
            <svg viewBox="0 0 200 200" role="img" aria-label="Reservation status distribution: {{ $reservationTotal }} total reservations">
                <circle cx="100" cy="100" r="76" fill="none" stroke="var(--line)" stroke-width="36"/>
                @foreach($counts as $status => $count)
                    @php($share = $reservationTotal ? $count / $reservationTotal * 100 : 0)
                    <circle cx="100" cy="100" r="76" pathLength="100" fill="none" stroke="{{ $palette[$status] ?? $otherColors[$loop->index % 3] }}" stroke-width="36" stroke-dasharray="{{ $share }} {{ 100 - $share }}" stroke-dashoffset="{{ -$offset }}" transform="rotate(-90 100 100)"><title>{{ ucfirst($status) }}: {{ $count }} ({{ number_format($share, 1) }}%)</title></circle>
                    @php($offset += $share)
                @endforeach
            </svg>
            <div class="reservation-donut-center"><strong>{{ number_format($reservationTotal) }}</strong><span>Total reservations</span></div>
        </div>
        <ul class="reservation-donut-legend">
            @forelse($counts as $status => $count)
                <li title="{{ $count }} {{ $status }} reservations"><span class="reservation-donut-dot" style="background:{{ $palette[$status] ?? $otherColors[$loop->index % 3] }}" aria-hidden="true"></span><span>{{ ucfirst($status) }}</span><strong>{{ number_format($reservationTotal ? $count / $reservationTotal * 100 : 0, 1) }}%</strong></li>
            @empty
                <li>No reservations yet.</li>
            @endforelse
        </ul>
    </div>
</article>
<style>
.reservation-donut-panel{min-width:0;display:flex;flex-direction:column;padding:22px!important}.reservation-donut-panel>h2{margin:0 0 16px;font:700 15px 'DM Sans',sans-serif;color:var(--ink)}.reservation-donut-layout{display:grid;grid-template-columns:minmax(150px,1fr) minmax(160px,1fr);align-items:center;gap:24px;flex:1}.reservation-donut-graphic{position:relative;width:100%;max-width:230px;justify-self:center;aspect-ratio:1}.reservation-donut-graphic svg{display:block;width:100%;height:100%}.reservation-donut-center{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;pointer-events:none}.reservation-donut-center strong{font:700 27px 'DM Sans',sans-serif;color:var(--ink);line-height:1.2}.reservation-donut-center span{margin-top:5px;color:var(--muted);font-size:10px}.reservation-donut-legend{list-style:none;padding:0;margin:0;display:grid;gap:22px}.reservation-donut-legend li{display:grid;grid-template-columns:10px minmax(0,1fr) auto;align-items:center;gap:9px;color:var(--ink);font-size:12px}.reservation-donut-legend strong{font-size:12px;font-weight:700;font-variant-numeric:tabular-nums}.reservation-donut-dot{width:9px;height:9px;border-radius:50%}html.dark-mode .reservation-donut-dot[style*="292b28"]{box-shadow:0 0 0 1px #92968e}@media(max-width:450px){.reservation-donut-layout{gap:14px;grid-template-columns:minmax(120px,1fr) minmax(130px,1fr)}.reservation-donut-center strong{font-size:23px}.reservation-donut-center span{font-size:9px}.reservation-donut-legend{gap:18px}}
</style>
<style>
.reservation-donut-layout{grid-template-columns:minmax(0,1.2fr) minmax(150px,1fr);gap:20px}
.reservation-donut-graphic{max-width:260px}
.reservation-donut-center strong{font-size:32px}
.reservation-donut-center span{font-size:11px}
.reservation-donut-legend{gap:26px}
.reservation-donut-legend li{grid-template-columns:12px minmax(0,1fr) auto;gap:10px;font-size:14px;font-weight:600}
.reservation-donut-legend strong{font-size:15px;font-weight:700}
.reservation-donut-dot{width:12px;height:12px}
@media(min-width:701px) and (max-width:1100px){.reservation-donut-layout{grid-template-columns:1fr}.reservation-donut-graphic{max-width:150px}.reservation-donut-legend{gap:12px}}
</style>
