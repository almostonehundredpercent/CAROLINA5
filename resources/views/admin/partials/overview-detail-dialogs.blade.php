<x-admin.modal id="dashboard-available-dialog">
    <x-slot:title>Available now · {{ $availableRoomDetails->count() }}</x-slot:title>
    <x-slot:description>Rooms available now, including rooms with reservations later.</x-slot:description>
    <div class="dashboard-detail-body"><section class="dashboard-detail-section">
        @if($availableRoomDetails->isNotEmpty())
            <div class="dashboard-detail-table-wrap" role="region" aria-label="Available rooms" tabindex="0">
                <table class="dashboard-detail-table">
                    <thead><tr><th scope="col">Room</th><th scope="col">Type</th><th scope="col">Capacity</th><th scope="col">Status</th></tr></thead>
                    <tbody>
                        @foreach($availableRoomDetails as $availableRoom)
                            <tr>
                                <td data-label="Room">{{ $availableRoom->name }}</td>
                                <td data-label="Type">{{ $availableRoom->room_type ?: '—' }}</td>
                                <td data-label="Capacity">{{ $availableRoom->guests }}</td>
                                <td data-label="Status"><span class="dashboard-detail-status">{{ $availableRoom->display_status === 'reserved' ? 'Reserved later' : 'Available' }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="dashboard-detail-empty">No rooms are available now.</p>
        @endif
        <p><a class="ov-control" href="{{ route('admin.rooms', ['room_status' => 'available']) }}">Open Rooms</a></p>
    </section></div>
</x-admin.modal>
<x-admin.modal id="dashboard-pending-dialog">
    <x-slot:title>Requests awaiting review · {{ $alerts['pending'] }}</x-slot:title>
    <x-slot:description>Pending bookings that still reserve room time.</x-slot:description>
    <div class="dashboard-detail-body"><section class="dashboard-detail-section">
        @if($pendingBookingDetails->isNotEmpty())
            <h3>Latest requests · showing {{ $pendingBookingDetails->count() }} of {{ $alerts['pending'] }}</h3>
            <div class="dashboard-detail-table-wrap" role="region" aria-label="Pending booking requests" tabindex="0">
                <table class="dashboard-detail-table">
                    <thead><tr><th scope="col">Reference</th><th scope="col">Guest</th><th scope="col">Room</th><th scope="col">Stay</th><th scope="col">Status</th></tr></thead>
                    <tbody>
                        @foreach($pendingBookingDetails as $requestBooking)
                            <tr>
                                <td data-label="Reference">{{ $requestBooking->reference }}</td>
                                <td data-label="Guest">{{ $requestBooking->guest_name ?? $requestBooking->user?->name ?? 'Guest' }}</td>
                                <td data-label="Room">{{ $requestBooking->room?->name ?? 'Room removed' }}</td>
                                <td data-label="Stay">{{ $requestBooking->check_in?->format('M j') }}–{{ $requestBooking->check_out?->format('M j, Y') }}</td>
                                <td data-label="Status"><span class="dashboard-detail-status">Pending</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="dashboard-detail-empty">No booking requests are awaiting review.</p>
        @endif
        @if(\App\Support\AdminPermissions::allows(auth()->user(), 'bookings'))
            <p><a class="ov-control" href="{{ route('admin.bookings', ['status' => 'pending']) }}">Open pending bookings</a></p>
        @endif
    </section></div>
</x-admin.modal>
<x-admin.modal id="dashboard-payments-dialog">
    <x-slot:title>Net payments today</x-slot:title>
    <x-slot:description>{{ $paymentDay }} · Philippine time</x-slot:description>
                <div class="dashboard-detail-body">
                    @if($paymentModalTotals === null)
                    <p class="dashboard-detail-empty">Today’s payment ledger is unavailable.</p>
                    @else
                    <div class="dashboard-detail-metrics">
                        <div><small>Total paid</small><strong>₱{{ number_format($paymentModalTotals['paid'], 2) }}</strong></div>
                        <div><small>Refunds recorded</small><strong>₱{{ number_format($paymentModalTotals['refunds'], 2) }}</strong></div>
                        <div><small>Business Funds stock purchases</small><strong>₱{{ number_format($paymentModalTotals['expenses'], 2) }}</strong></div>
                        <div><small>Net after refunds and purchases</small><strong>₱{{ number_format($paymentModalTotals['net_collected'], 2) }}</strong></div>
                    </div>
                    <section class="dashboard-detail-section"><h3>Latest payment and refund entries</h3>
                        @if($paymentDetails->isNotEmpty())<div class="dashboard-detail-table-wrap" role="region" aria-label="Latest payment and refund records" tabindex="0"><table class="dashboard-detail-table"><thead><tr><th>Recorded</th><th>Reference</th><th>Guest</th><th>Method</th><th>Status</th><th>Amount</th></tr></thead><tbody>
                            @foreach($paymentDetails as $paymentEntry)<tr><td data-label="Recorded">{{ ($paymentEntry->paid_at ?? $paymentEntry->created_at)?->copy()->timezone('Asia/Manila')->format('g:i A') ?? '—' }}</td><td data-label="Reference">{{ $paymentEntry->booking?->reference ?? '—' }}</td><td data-label="Guest">{{ $paymentEntry->booking?->guest_name ?? $paymentEntry->booking?->user?->name ?? 'Guest' }}</td><td data-label="Method">{{ ucfirst($paymentEntry->method ?? '—') }}
                                @if(($reason = $paymentEntry->checkoutExtraReason()) !== null)
                                    <br><strong>Extra checkout payment</strong><br><small>{{ $reason }}</small>
                                @endif
                            </td><td data-label="Status"><span class="dashboard-detail-status">{{ ucfirst($paymentEntry->status) }}</span></td><td data-label="Amount">{{ $paymentEntry->status === 'refunded' ? '−' : '' }}₱{{ number_format((float) $paymentEntry->amount, 2) }}</td></tr>@endforeach
                        </tbody></table></div>@else<p class="dashboard-detail-empty">No payments or refunds recorded today.</p>@endif
                    </section>
                    @endif
                </div>

</x-admin.modal>
        <x-admin.modal id="dashboard-bookings-dialog">
    <x-slot:title>Bookings this month · {{ $monthlyBookingCount }}</x-slot:title>
    <x-slot:description>{{ $paymentMonth }} · Bookings created month to date (Philippine time)</x-slot:description>
                <div class="dashboard-detail-body">
                    <div class="dashboard-detail-metrics"><div><small>Pending</small><strong>{{ $monthlyBookingCounts->get('pending', 0) }}</strong></div><div><small>Confirmed</small><strong>{{ $monthlyBookingCounts->get('confirmed', 0) }}</strong></div><div><small>Cancelled</small><strong>{{ $monthlyBookingCounts->get('cancelled', 0) }}</strong></div></div>
                    <section class="dashboard-detail-section"><h3>Latest bookings this month · showing {{ $monthlyBookingDetails->count() }} of {{ $monthlyBookingCount }}</h3>
                        @if($monthlyBookingDetails->isNotEmpty())<div class="dashboard-detail-table-wrap" role="region" aria-label="Latest booking records" tabindex="0"><table class="dashboard-detail-table"><thead><tr><th>Created</th><th>Reference</th><th>Guest</th><th>Room</th><th>Stay</th><th>Status</th><th>Total</th></tr></thead><tbody>
                            @foreach($monthlyBookingDetails as $modalBooking)<tr><td data-label="Created">{{ $modalBooking->created_at?->copy()->timezone('Asia/Manila')->format('M j, Y') }}</td><td data-label="Reference">{{ $modalBooking->reference }}</td><td data-label="Guest">{{ $modalBooking->guest_name ?? $modalBooking->user?->name ?? 'Guest' }}</td><td data-label="Room">{{ $modalBooking->room?->name ?? 'Room removed' }}</td><td data-label="Stay">{{ $modalBooking->check_in?->format('M j') }}–{{ $modalBooking->check_out?->format('M j, Y') }}</td><td data-label="Status"><span class="dashboard-detail-status">{{ ucfirst($modalBooking->status) }}</span></td><td data-label="Total">₱{{ number_format((float) $modalBooking->total_amount, 2) }}</td></tr>@endforeach
                        </tbody></table></div>@else<p class="dashboard-detail-empty">No reservations have been created this month.</p>@endif
                    </section>
                </div>

</x-admin.modal>
        <x-admin.modal id="dashboard-confirmed-dialog">
    <x-slot:title>Confirmed this month · {{ $confirmedBookings->count() }}</x-slot:title>
    <x-slot:description>{{ $paymentMonth }} · Bookings created this month and currently confirmed (Philippine time)</x-slot:description>
                <div class="dashboard-detail-body"><section class="dashboard-detail-section">
                    @if($confirmedBookings->isNotEmpty())<div class="dashboard-detail-table-wrap" role="region" aria-label="Confirmed reservations" tabindex="0"><table class="dashboard-detail-table"><thead><tr><th>Reference</th><th>Guest</th><th>Room</th><th>Check-in</th><th>Check-out</th><th>Stay status</th></tr></thead><tbody>
                        @foreach($confirmedBookings as $confirmedBooking)<tr><td data-label="Reference">{{ $confirmedBooking->reference }}</td><td data-label="Guest">{{ $confirmedBooking->guest_name ?? $confirmedBooking->user?->name ?? 'Guest' }}</td><td data-label="Room">{{ $confirmedBooking->room?->name ?? 'Room removed' }}</td><td data-label="Check-in">{{ $confirmedBooking->check_in_at?->format('M j, Y g:i A') ?? $confirmedBooking->check_in?->format('M j, Y') ?? '—' }}</td><td data-label="Check-out">{{ $confirmedBooking->check_out_at?->format('M j, Y g:i A') ?? $confirmedBooking->check_out?->format('M j, Y') ?? '—' }}</td><td data-label="Stay status"><span class="dashboard-detail-status">{{ $confirmedBooking->checked_out_at ? 'Checked out' : ($confirmedBooking->checked_in_at ? 'Checked in' : 'Upcoming') }}</span></td></tr>@endforeach
                    </tbody></table></div>@else<p class="dashboard-detail-empty">No currently confirmed reservations were created this month.</p>@endif
                </section></div>

</x-admin.modal>
