@if($item['primary'] === 'review')
    <a class="bk-button bk-primary" data-bk-open href="{{ route('admin.bookings.show', $booking) }}">Review</a>
@elseif($item['primary'])
    <button class="bk-button bk-primary" type="button" data-bk-action="{{ $item['primary'] }}">{{ $item['primary'] === 'check_in' ? 'Check in' : 'Check out' }}</button>
@elseif($item['fallback'] && $item['status'] !== 'completed')
    <a class="bk-button bk-no-show" data-bk-open href="{{ route('admin.bookings.show', $booking) }}">{{ $item['fallback'] }}</a>
@else
    <span class="bk-muted">{{ match ($item['status']) { 'completed' => 'Completed', 'cancelled' => 'Cancelled', default => 'Upcoming' } }}</span>
@endif
