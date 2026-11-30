@if($entries->isNotEmpty())
<div class="dashboard-detail-table-wrap" role="region" aria-label="{{ $tableLabel }}" tabindex="0">
    <table class="dashboard-detail-table">
        <thead><tr><th>{{ $dateLabel }}</th><th>Reference</th><th>Guest</th><th>Room</th><th>Status</th><th>Total</th></tr></thead>
        <tbody>
            @foreach($entries as $entry)
            <tr>
                <td>{{ data_get($entry, $dateField)?->format('M j, Y g:i A') ?? '—' }}</td>
                <td>{{ $entry->reference ?? '—' }}</td>
                <td>{{ $entry->guest_name ?? $entry->user?->name ?? 'Guest' }}</td>
                <td>{{ $entry->room?->name ?? '—' }}</td>
                <td>{{ ucfirst($entry->status ?? '—') }}</td>
                <td>₱{{ number_format((float) $entry->total_amount, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@else
<p class="dashboard-detail-empty">{{ $emptyMessage }}</p>
@endif
