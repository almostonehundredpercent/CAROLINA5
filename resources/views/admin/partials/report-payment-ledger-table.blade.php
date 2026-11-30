@php($entries = in_array('all', $statuses, true) ? $reportPaymentEntries : $reportPaymentEntries->whereIn('status', $statuses))
@if($entries->isNotEmpty())
<div class="dashboard-detail-table-wrap" role="region" aria-label="{{ $tableLabel }}" tabindex="0">
    <table class="dashboard-detail-table">
        <thead><tr><th>Recorded</th><th>Reference</th><th>Guest</th><th>Room</th><th>Method</th>@if($showNetImpact)<th>Status</th><th>Net impact</th>@else<th>Amount</th>@endif</tr></thead>
        <tbody>
            @foreach($entries as $entry)
            <tr>
                <td>{{ $entry->paid_at?->format('M j, Y g:i A') ?? '—' }}</td>
                <td>{{ $entry->booking?->reference ?? '—' }}</td>
                <td>{{ $entry->booking?->guest_name ?? $entry->booking?->user?->name ?? 'Guest' }}</td>
                <td>{{ $entry->booking?->room?->name ?? '—' }}</td>
                <td>{{ ucfirst($entry->method ?? '—') }}</td>
                @if($showNetImpact)
                <td><span class="dashboard-detail-status {{ $entry->status === 'paid' ? 'is-paid' : ($entry->status === 'refunded' ? 'is-refunded' : '') }}">{{ ucfirst($entry->status) }}</span></td>
                <td>{{ $entry->status === 'refunded' ? '−' : '+' }}₱{{ number_format((float) $entry->amount, 2) }}</td>
                @else
                <td>₱{{ number_format((float) $entry->amount, 2) }}</td>
                @endif
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@else
<p class="dashboard-detail-empty">{{ $emptyMessage }}</p>
@endif
