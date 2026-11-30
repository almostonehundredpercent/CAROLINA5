@if($room->pending_room_checkups?->isNotEmpty())
    <section aria-label="Checkout room checkups">
        <h3>Checkout room checkups</h3>
        <ul>
            @foreach($room->pending_room_checkups as $checkup)
                <li>
                    {{ $checkup->due_at->lte(\App\Support\PropertyTime::now()) ? 'Overdue since' : 'Due' }}
                    <time datetime="{{ $checkup->due_at->toIso8601String() }}">{{ $checkup->due_at->format('M j, g:i A') }}</time>
                    · <a href="{{ route('admin.room-operations.checkups.show', $checkup) }}">Open checkout checkup</a>
                </li>
            @endforeach
        </ul>
    </section>
@endif
