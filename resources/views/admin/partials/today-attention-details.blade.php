@php
    $attentionItems = collect();
    foreach ($departures->sortBy('check_out_at') as $booking) {
        $attentionItems->push(['label' => $booking->check_out_at?->lt($propertyNow) ? 'Checkout overdue' : 'Checkout due', 'title' => ($booking->room?->name ?? 'Room').' · '.($booking->guest_name ?? $booking->user?->name ?? 'Guest'), 'detail' => $booking->check_out_at?->format('M j · g:i A') ?? $booking->check_out?->format('M j'), 'url' => route('admin.bookings.show', $booking)]);
    }
    foreach ($arrivals->sortBy('check_in_at') as $booking) {
        $attentionItems->push(['label' => 'Awaiting arrival', 'title' => ($booking->room?->name ?? 'Room').' · '.($booking->guest_name ?? $booking->user?->name ?? 'Guest'), 'detail' => $booking->check_in_at?->format('M j · g:i A') ?? $booking->check_in?->format('M j'), 'url' => route('admin.bookings.show', $booking)]);
    }
    foreach ($roomOperationBlocks as $block) {
        $attentionItems->push(['label' => ucfirst($block->status), 'title' => $block->room?->name ?? 'Room', 'detail' => ($block->starts_at?->format('M j · g:i A') ?? 'Unscheduled').' – '.($block->ends_at?->format('M j · g:i A') ?? 'No end time'), 'url' => route('admin.room-operations')]);
    }
    foreach ($pendingBookingRequests->merge($pastPendingBookings)->unique('id') as $booking) {
        $attentionItems->push(['label' => 'Pending booking review', 'title' => $booking->reference.' · '.($booking->room?->name ?? 'Room'), 'detail' => $booking->check_in?->format('M j, Y') ?? 'No stay date', 'url' => route('admin.bookings.show', $booking)]);
    }
@endphp
<div class="today-attention-details">
    <div class="today-attention-details-heading"><h3>Action details</h3><span>{{ $attentionItems->count() }} item{{ $attentionItems->count() === 1 ? '' : 's' }}</span></div>
    @forelse($attentionItems->take(6) as $item)
        <a class="today-attention-detail" href="{{ $item['url'] }}"><div><small>{{ $item['label'] }}</small><strong>{{ $item['title'] }}</strong><span>{{ $item['detail'] }}</span></div><span aria-hidden="true">→</span></a>
    @empty
        <p class="frontdesk-empty">No arrivals, departures, room tasks, or booking reviews need attention.</p>
    @endforelse
    @if($attentionItems->count() > 6)<small class="today-attention-more">Showing 6 of {{ $attentionItems->count() }} items. Open Shift details below for the full lists.</small>@endif
</div>
<style>
.today-attention-details{margin-top:22px;padding-top:16px;border-top:1px solid var(--frontdesk-border)}.today-attention-details-heading{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:8px}.today-attention-details-heading h3{margin:0;font-size:13px;color:var(--frontdesk-ink)}.today-attention-details-heading>span{font-size:11px;color:var(--frontdesk-muted)}.today-attention-detail{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:12px 0;border-bottom:1px solid var(--frontdesk-border);text-decoration:none;color:var(--frontdesk-ink)}.today-attention-detail>div{display:grid;gap:4px;min-width:0}.today-attention-detail small{font-size:10px;color:var(--frontdesk-accent);font-weight:700}.today-attention-detail strong{font-size:12px;line-height:1.4}.today-attention-detail div>span{font-size:11px;color:var(--frontdesk-muted)}.today-attention-detail:hover strong{text-decoration:underline}.today-attention-more{display:block;margin-top:12px;font-size:11px;color:var(--frontdesk-muted)}
</style>
