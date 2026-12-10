@php
    $canBook = \App\Support\AdminPermissions::allows(auth()->user(), 'bookings');
    $canViewGuests = \App\Support\AdminPermissions::allows(auth()->user(), 'guests');
@endphp

<section class="ov-section" id="bookings">
    <header class="ov-section-heading"><h2>Recent bookings</h2>@if($canBook)<a class="ov-control" href="{{ route('admin.bookings') }}">All bookings</a>@endif</header>
    <div class="ov-card ov-bookings">
        @if($bookings->isEmpty())
            <div class="ov-empty"><span class="ov-icon" aria-hidden="true">▤</span><p>No bookings have been placed yet.</p></div>
        @else
            <table class="ov-table" aria-label="Recent bookings">
                <thead><tr><th scope="col">Guest</th><th scope="col">Room</th><th scope="col">Stay dates</th><th scope="col">Total</th><th scope="col">Booking status</th><th scope="col">Payment</th><th scope="col">Actions</th></tr></thead>
                <tbody>
                    @foreach($bookings->take(5) as $booking)
                        @php
                            $guest = $booking->guest_name ?? $booking->user?->name ?? 'Guest';
                            $email = $booking->guest_email ?? $booking->user?->email;
                            $initials = collect(preg_split('/\s+/', trim($guest)))->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
                            $verified = $booking->deposit_status === 'verified' || $booking->deposit_verified_at;
                            $nights = (int) $booking->check_in->diffInDays($booking->check_out, true);
                            $payment = $booking->payment_status ?: 'pending';
                            $detail = route('admin.bookings.show', $booking);
                            $actionId = 'ov-booking-'.$booking->id;
                        @endphp
                        <tr data-ov-booking="{{ $booking->id }}" @if($canBook) data-row-href="{{ $detail }}" @endif>
                            <td class="ov-guest"><div class="ov-guest-content"><span class="ov-avatar" aria-hidden="true">{{ $initials }}</span><div>
                                @if($canBook)<a class="ov-guest-link" href="{{ $detail }}"><strong>{{ $guest }}</strong></a>@else<strong>{{ $guest }}</strong>@endif
                                @if($email)<small>{{ $email }}</small>@endif
                                <button type="button" class="ov-reference" data-copy="{{ $booking->reference }}" aria-label="Copy booking reference {{ $booking->reference }}">{{ $booking->reference }}</button>
                            </div></div></td>
                            <td class="ov-room" data-label="Room">{{ $booking->room?->name ?? 'Room removed' }}</td>
                            <td class="ov-stay" data-label="Stay dates">{{ $booking->check_in->format('M j') }}–{{ $booking->check_out->format($booking->check_in->isSameMonth($booking->check_out) ? 'j' : 'M j') }} <small>{{ $nights }} {{ Str::plural('night', $nights) }}</small></td>
                            <td class="ov-total" data-label="Total">₱{{ number_format($booking->total_amount, 2) }}@if((float) $booking->deposit_amount > 0)<small>Deposit ₱{{ number_format($booking->deposit_amount, 2) }} · {{ $verified ? 'verified' : 'awaiting' }}</small>@endif</td>
                            <td class="ov-booking-status"><span class="ov-badge" data-status="{{ $booking->status }}"><span aria-hidden="true" data-badge-icon>{{ match($booking->status) {'confirmed' => '✓', 'cancelled' => '×', default => '◷'} }}</span><span data-badge-label>{{ ucfirst($booking->status) }}</span></span></td>
                            <td class="ov-payment"><span class="ov-badge" data-status="{{ $payment }}"><span aria-hidden="true">{{ match($payment) {'paid' => '✓', 'partial' => '◐', default => '◷'} }}</span>{{ ucfirst($payment) }}</span></td>
                            <td class="ov-row-actions">
                                @if($canBook)
                                    <button type="button" class="ov-control ov-kebab" data-popup="{{ $actionId }}-menu" aria-haspopup="menu" aria-expanded="false" aria-label="Actions for {{ $booking->reference }}">⋯</button>
                                    <div class="admin-popover" role="menu" id="{{ $actionId }}-menu" hidden>
                                        <a class="popup-menu-link" role="menuitem" href="{{ $detail }}">View details</a>
                                        <button role="menuitem" type="button" data-popup="ov-status-dialog" data-booking-update="{{ route('admin.bookings.update', $booking) }}" data-booking-id="{{ $booking->id }}" data-booking-status="{{ $booking->status }}" data-payment-status="{{ $payment }}" data-payment-url="{{ $detail }}#payment-details" data-payment-verified="{{ $verified ? '1' : '0' }}">Change status</button>
                                        <button role="menuitem" type="button" data-copy="{{ $booking->reference }}">Copy booking ref</button>
                                        @if($canViewGuests)<a class="popup-menu-link" role="menuitem" href="{{ $bookingGuestUrls[$booking->id] }}">Open guest</a>@endif
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
        @if($canBook)<footer><a class="ov-bookings-link" href="{{ route('admin.bookings') }}">View all bookings <span aria-hidden="true">→</span></a></footer>@endif
    </div>
</section>

@if($canBook)
    <x-admin.modal id="ov-status-dialog" icon="▤">
        <x-slot:title>Change booking status</x-slot:title>
        <x-slot:description>Update this reservation or open its payment record.</x-slot:description>
        <form method="POST" data-popup-form data-ov-status-form>
            @csrf
            @method('PATCH')
            <label for="ov-booking-status">Booking status</label>
            <select name="status" id="ov-booking-status" required>
                <option value="pending">Pending</option><option value="confirmed">Confirmed</option><option value="cancelled">Cancelled</option>
            </select>
            <small data-field-error="status"></small>
            <label for="ov-payment-status">Payment status</label>
            <select id="ov-payment-status" disabled>
                <option value="pending">Pending</option><option value="partial">Partial</option><option value="paid">Paid</option><option value="refunded">Refunded</option>
            </select>
            <small data-payment-help></small>
            <label for="ov-staff-note">Note (optional)</label>
            <textarea id="ov-staff-note" name="staff_note" maxlength="500"></textarea>
            <small data-field-error="staff_note"></small>
            <p class="popup-warning" data-cancel-warning hidden>⚠ This cancels the reservation and releases the room. Refunds are handled separately.</p>
            <p data-form-error role="alert"></p>
            <footer><button class="ov-control" type="button" data-popup-close>Cancel</button><button class="ov-control ov-primary" type="submit">Save changes</button></footer>
        </form>
    </x-admin.modal>
@endif
