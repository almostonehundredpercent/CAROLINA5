@if($item['primary'] === 'review')
    <a class="bk-button bk-primary" data-bk-open href="{{ route('admin.bookings.show', $booking) }}">Review</a>
@elseif($item['primary'])
    <button class="bk-button bk-primary" type="button" data-bk-action="{{ $item['primary'] }}">{{ $item['primary'] === 'check_in' ? 'Check in' : 'Check out' }}</button>
@else
    <span class="bk-muted">{{ $item['fallback'] ?? match ($item['status']) { 'completed' => 'Completed', 'cancelled' => 'Cancelled', default => 'Upcoming' } }}</span>
@endif
