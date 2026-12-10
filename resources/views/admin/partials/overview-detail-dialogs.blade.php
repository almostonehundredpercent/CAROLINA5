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
                            @foreach($paymentDetails as $paymentEntry)<tr><td>{{ ($paymentEntry->paid_at ?? $paymentEntry->created_at)?->copy()->timezone('Asia/Manila')->format('g:i A') ?? '—' }}</td><td>{{ $paymentEntry->booking?->reference ?? '—' }}</td><td>{{ $paymentEntry->booking?->guest_name ?? $paymentEntry->booking?->user?->name ?? 'Guest' }}</td><td>{{ ucfirst($paymentEntry->method ?? '—') }}</td><td><span class="dashboard-detail-status">{{ ucfirst($paymentEntry->status) }}</span></td><td>{{ $paymentEntry->status === 'refunded' ? '−' : '' }}₱{{ number_format((float) $paymentEntry->amount, 2) }}</td></tr>@endforeach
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
                            @foreach($monthlyBookingDetails as $modalBooking)<tr><td>{{ $modalBooking->created_at?->copy()->timezone('Asia/Manila')->format('M j, Y') }}</td><td>{{ $modalBooking->reference }}</td><td>{{ $modalBooking->guest_name ?? $modalBooking->user?->name ?? 'Guest' }}</td><td>{{ $modalBooking->room?->name ?? 'Room removed' }}</td><td>{{ $modalBooking->check_in?->format('M j') }}–{{ $modalBooking->check_out?->format('M j, Y') }}</td><td><span class="dashboard-detail-status">{{ ucfirst($modalBooking->status) }}</span></td><td>₱{{ number_format((float) $modalBooking->total_amount, 2) }}</td></tr>@endforeach
                        </tbody></table></div>@else<p class="dashboard-detail-empty">No reservations have been created this month.</p>@endif
                    </section>
                </div>

</x-admin.modal>
        <x-admin.modal id="dashboard-confirmed-dialog">
    <x-slot:title>Confirmed this month · {{ $confirmedBookings->count() }}</x-slot:title>
    <x-slot:description>{{ $paymentMonth }} · Bookings created this month and currently confirmed (Philippine time)</x-slot:description>
                <div class="dashboard-detail-body"><section class="dashboard-detail-section">
                    @if($confirmedBookings->isNotEmpty())<div class="dashboard-detail-table-wrap" role="region" aria-label="Confirmed reservations" tabindex="0"><table class="dashboard-detail-table"><thead><tr><th>Reference</th><th>Guest</th><th>Room</th><th>Check-in</th><th>Check-out</th><th>Stay status</th></tr></thead><tbody>
                        @foreach($confirmedBookings as $confirmedBooking)<tr><td>{{ $confirmedBooking->reference }}</td><td>{{ $confirmedBooking->guest_name ?? $confirmedBooking->user?->name ?? 'Guest' }}</td><td>{{ $confirmedBooking->room?->name ?? 'Room removed' }}</td><td>{{ $confirmedBooking->check_in_at?->format('M j, Y g:i A') ?? $confirmedBooking->check_in?->format('M j, Y') ?? '—' }}</td><td>{{ $confirmedBooking->check_out_at?->format('M j, Y g:i A') ?? $confirmedBooking->check_out?->format('M j, Y') ?? '—' }}</td><td><span class="dashboard-detail-status">{{ $confirmedBooking->checked_out_at ? 'Checked out' : ($confirmedBooking->checked_in_at ? 'Checked in' : 'Upcoming') }}</span></td></tr>@endforeach
                    </tbody></table></div>@else<p class="dashboard-detail-empty">No currently confirmed reservations were created this month.</p>@endif
                </section></div>

</x-admin.modal>
