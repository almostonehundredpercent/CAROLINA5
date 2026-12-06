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
<link rel="stylesheet" href="{{ asset('css/admin-reservation-donut-styles-1.css') }}?v={{ filemtime(public_path('css/admin-reservation-donut-styles-1.css')) }}">
<link rel="stylesheet" href="{{ asset('css/admin-reservation-donut-styles-2.css') }}?v={{ filemtime(public_path('css/admin-reservation-donut-styles-2.css')) }}">
