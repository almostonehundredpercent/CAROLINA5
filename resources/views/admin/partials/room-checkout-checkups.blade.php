@if($room->pending_room_checkups?->isNotEmpty())
    <section @if($priority ?? false) class="room-checkout-priority" @endif aria-label="Checkout room checkups">
        @if($priority ?? false)<h2>Checkout room checkups</h2>@else<h3>Checkout room checkups</h3>@endif
        <ul>
            @foreach($room->pending_room_checkups as $checkup)
                <li>
                    <span>{{ $checkup->due_at->lte(\App\Support\PropertyTime::now()) ? 'Overdue since' : 'Due' }}
                    <time datetime="{{ $checkup->due_at->toIso8601String() }}">{{ $checkup->due_at->format('M j, g:i A') }}</time></span>
                    @unless($priority ?? false) · @endunless
                    <a @if($priority ?? false) class="room-inspection-link" @endif href="{{ route('admin.room-operations.checkups.show', $checkup) }}">Open checkout checkup</a>
                </li>
            @endforeach
        </ul>
    </section>
@endif
