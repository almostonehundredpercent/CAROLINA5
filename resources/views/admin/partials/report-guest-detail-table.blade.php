@php($entries = $guestGroup === 'all' ? $guestReportDetails : $guestReportDetails->where('returning', $guestGroup === 'returning')->values())
@if($entries->isNotEmpty())
<div class="dashboard-detail-table-wrap" role="region" aria-label="{{ $tableLabel }}" tabindex="0">
    <table class="dashboard-detail-table">
        <thead><tr><th>Guest</th><th>Email</th><th>Bookings</th><th>Rooms</th><th>First booking</th><th>Latest booking</th></tr></thead>
        <tbody>
            @foreach($entries as $entry)
            <tr>
                <td>{{ $entry['name'] }}</td>
                <td>{{ $entry['email'] ?: '—' }}</td>
                <td>{{ $entry['bookings'] }}</td>
                <td>{{ $entry['rooms'] ?: '—' }}</td>
                <td>{{ $entry['first_booking']?->format('M j, Y g:i A') ?? '—' }}</td>
                <td>{{ $entry['latest_booking']?->format('M j, Y g:i A') ?? '—' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@else
<p class="dashboard-detail-empty">{{ $emptyMessage }}</p>
@endif
